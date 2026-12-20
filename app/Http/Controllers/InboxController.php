<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Attachment;
use App\Models\MailDomain;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeDomains = MailDomain::activeDomains();
        $defaultDomain = MailDomain::defaultDomainName();
        $search = trim((string) $request->query('q', ''));
        $filter = trim((string) $request->query('filter', 'all'));

        $addrQuery = Address::query()
            ->with('user:id,name,email')
            ->withCount('messages')
            ->withMax('messages', 'received_at');

        if (! $user?->isAdmin()) {
            $addrQuery->where('user_id', $user?->id);
        } elseif ($request->filled('owner_id')) {
            $addrQuery->where('user_id', (int) $request->query('owner_id'));
        }

        $addresses = $addrQuery
            ->orderByDesc('messages_max_received_at')
            ->orderByDesc('id')
            ->get();

        $activeAddress = null;
        if ($request->filled('address_id')) {
            $activeAddress = $addresses->firstWhere('id', (int) $request->query('address_id'));
        } elseif ($request->filled('address')) {
            $rawAddr = strtolower(trim((string) $request->query('address')));
            if (str_contains($rawAddr, '@')) {
                [$local, $dom] = explode('@', $rawAddr, 2);
                $activeAddress = $addresses->first(
                    fn (Address $a) => $a->local_part === $local && $a->domain === $dom
                );
            } else {
                $activeAddress = $addresses->first(
                    fn (Address $a) => $a->local_part === $rawAddr && $a->domain === $defaultDomain
                );
            }
        }

        $messages = collect();
        $activeMessage = null;

        if ($activeAddress) {
            $msgQuery = $activeAddress->messages()->with('attachments');

            if ($search !== '') {
                $msgQuery->where(function ($q) use ($search) {
                    $q->where('from_addr', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%");
                });
            }

            if ($filter === 'otp') {
                $msgQuery->where(function ($q) {
                    $q->whereNotNull('detected_otp')
                        ->orWhere('subject', 'like', '%verif%')
                        ->orWhere('subject', 'like', '%otp%')
                        ->orWhere('subject', 'like', '%kode%')
                        ->orWhere('subject', 'like', '%code%')
                        ->orWhere('subject', 'like', '%reset%');
                });
            }

            $messages = $msgQuery->limit(200)->get();

            if ($request->filled('message')) {
                $activeMessage = $messages->firstWhere('id', (int) $request->query('message'));
            }
            if (! $activeMessage && $messages->isNotEmpty()) {
                $activeMessage = $messages->first();
            }

            if ($activeMessage && ! $activeMessage->is_read) {
                $activeMessage->update(['is_read' => true]);
            }
        }

        return view('inbox', [
            'activeNav' => 'home',
            'mailDomain' => $activeAddress?->domain ?: $defaultDomain,
            'activeDomains' => $activeDomains,
            'addresses' => $addresses,
            'activeAddress' => $activeAddress,
            'messages' => $messages,
            'activeMessage' => $activeMessage,
            'search' => $search,
            'filter' => $filter,
            'allUsers' => $user?->isAdmin()
                ? User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email'])
                : collect(),
        ]);
    }

    /**
     * Create a new permanent custom address, or reopen an existing one if typed again.
     */
    public function openOrCreateAddress(Request $request): RedirectResponse
    {
        $rawLocal = strtolower(trim((string) $request->input('local_part', '')));
        $typedDomain = null;
        if (str_contains($rawLocal, '@')) {
            [$rawLocal, $typedDomain] = explode('@', $rawLocal, 2);
            $typedDomain = trim($typedDomain);
        }

        $domain = $typedDomain ?: strtolower(trim((string) $request->input('domain', '')));
        if ($domain === '') {
            $domain = MailDomain::defaultDomainName();
        }

        $request->merge(['local_part' => $rawLocal, 'domain' => $domain]);

        $validated = $request->validate([
            'local_part' => [
                'required',
                'string',
                'min:1',
                'max:64',
                'regex:/^[a-z0-9](?:[a-z0-9._-]{0,62}[a-z0-9])?$/',
                'not_regex:/\.\./',
            ],
            'domain' => ['required', 'string', 'max:255'],
            'label' => ['nullable', 'string', 'max:255'],
        ], [
            'local_part.regex' => 'Bagian lokal hanya boleh huruf kecil, angka, titik, garis bawah, atau tanda hubung, dan tidak diawali/diakhiri tanda baca.',
            'local_part.not_regex' => 'Bagian lokal tidak boleh mengandung dua titik berurutan (..).',
        ]);

        if (MailDomain::query()->exists()) {
            $isActiveDomain = MailDomain::query()
                ->where('domain', $domain)
                ->where('is_active', true)
                ->exists();

            if (! $isActiveDomain) {
                return back()
                    ->withInput()
                    ->withErrors(['domain' => "Domain {$domain} tidak terdaftar atau sedang nonaktif."]);
            }
        }

        $address = Address::query()
            ->where('local_part', $validated['local_part'])
            ->where('domain', $domain)
            ->first();

        if ($address) {
            $user = $request->user();
            if (! $user?->isAdmin() && $address->user_id !== $user?->id) {
                return back()
                    ->withInput()
                    ->withErrors(['local_part' => "Alamat {$address->full_address} sudah dimiliki oleh akun lain."]);
            }

            if (! empty($validated['label']) && $address->label !== $validated['label']) {
                $address->update(['label' => trim((string) $validated['label'])]);
            }

            return redirect()
                ->route('home', ['address_id' => $address->id])
                ->with('toast', "Alamat {$address->full_address} dibuka kembali.");
        }

        $address = Address::query()->create([
            'user_id' => $request->user()?->id,
            'local_part' => $validated['local_part'],
            'domain' => $domain,
            'label' => ! empty($validated['label']) ? trim((string) $validated['label']) : null,
            'permanent' => true,
        ]);

        return redirect()
            ->route('home', ['address_id' => $address->id])
            ->with('toast', "Alamat permanen {$address->full_address} siap digunakan.");
    }

    public function transferAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $targetUser = User::query()->findOrFail($validated['user_id']);
        $address->update(['user_id' => $targetUser->id]);

        return redirect()
            ->route('home', ['address_id' => $address->id])
            ->with('toast', "Alamat {$address->full_address} berhasil dipindahkan ke {$targetUser->name}.");
    }

    public function destroyAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin() || $address->user_id === $request->user()?->id, 403);

        $disk = (string) config('tempmail.attachment_disk', 'local');
        $fullAddress = $address->full_address;

        $address->load('messages.attachments');
        foreach ($address->messages as $msg) {
            foreach ($msg->attachments as $att) {
                Storage::disk($disk)->delete($att->storage_path);
            }
        }

        $address->delete();

        return redirect()
            ->route('home')
            ->with('toast', "Alamat {$fullAddress} beserta seluruh emailnya telah dihapus.");
    }

    public function destroyMessage(Request $request, Message $message): RedirectResponse
    {
        $message->loadMissing('address', 'attachments');
        abort_unless($request->user()?->isAdmin() || $message->address?->user_id === $request->user()?->id, 403);

        $disk = (string) config('tempmail.attachment_disk', 'local');
        $addressId = $message->address_id;

        foreach ($message->attachments as $att) {
            Storage::disk($disk)->delete($att->storage_path);
        }

        $message->delete();

        return redirect()
            ->route('home', ['address_id' => $addressId])
            ->with('toast', 'Email telah dihapus.');
    }

    public function downloadAttachment(Request $request, Attachment $attachment): StreamedResponse
    {
        $attachment->loadMissing('message.address');
        abort_unless($request->user()?->isAdmin() || $attachment->message?->address?->user_id === $request->user()?->id, 403);

        $disk = (string) config('tempmail.attachment_disk', 'local');
        abort_unless(Storage::disk($disk)->exists($attachment->storage_path), 404);

        return Storage::disk($disk)->download(
            $attachment->storage_path,
            $attachment->filename ?: 'attachment.bin'
        );
    }

    public function pollMessages(Request $request, Address $address): JsonResponse
    {
        abort_unless($request->user()?->isAdmin() || $address->user_id === $request->user()?->id, 403);

        $latest = $address->messages()
            ->select(['id', 'from_addr', 'subject', 'received_at', 'is_read', 'detected_otp'])
            ->limit(30)
            ->get();

        return response()->json([
            'ok' => true,
            'count' => $address->messages()->count(),
            'latest_id' => $latest->first()?->id,
            'messages' => $latest,
        ]);
    }
}
