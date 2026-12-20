<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Attachment;
use App\Models\Contact;
use App\Models\ContactCategory;
use App\Models\EmailTemplate;
use App\Models\MailDomain;
use App\Models\Message;
use App\Models\User;
use App\Services\MailtrapMailService;
use App\Services\ResendMailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeDomains = MailDomain::activeDomains();
        $defaultDomain = MailDomain::defaultDomainName();
        $search = trim((string) $request->query('q', ''));
        $filter = trim((string) $request->query('filter', 'all'));
        $folder = match ($request->query('folder')) {
            'sent' => 'sent',
            'draft' => 'draft',
            default => 'inbox',
        };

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
        } elseif ($addresses->isNotEmpty()) {
            // Initial visit to /: auto-select the first saved address
            $activeAddress = $addresses->first();
        }

        $messages = collect();
        $activeMessage = null;
        $inboxCount = 0;
        $sentCount = 0;
        $draftCount = 0;

        if ($activeAddress) {
            $inboxCount = $activeAddress->messages()
                ->where('direction', Message::DIRECTION_INBOUND)
                ->count();
            $sentCount = $activeAddress->messages()
                ->where('direction', Message::DIRECTION_OUTBOUND)
                ->count();
            $draftCount = $activeAddress->messages()
                ->where('direction', Message::DIRECTION_DRAFT)
                ->count();

            $targetDirection = match ($folder) {
                'sent' => Message::DIRECTION_OUTBOUND,
                'draft' => Message::DIRECTION_DRAFT,
                default => Message::DIRECTION_INBOUND,
            };

            $msgQuery = $activeAddress->messages()
                ->with('attachments')
                ->where('direction', $targetDirection);

            if ($search !== '') {
                $msgQuery->where(function ($q) use ($search) {
                    $q->where('from_addr', 'like', "%{$search}%")
                        ->orWhere('to_addr', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%");
                });
            }

            if ($folder === 'inbox' && $filter === 'otp') {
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

        $resendEnabled = ResendMailService::isConfigured();
        $mailtrapEnabled = MailtrapMailService::isConfigured();
        $activeDomainCanSend = $activeAddress ? MailDomain::canDomainSend($activeAddress->domain) : false;

        $catQuery = ContactCategory::query()->withCount('contacts')->orderBy('name');
        $contactQuery = Contact::query()->with('categories:id,name')->orderBy('name')->orderBy('email');
        $tplQuery = EmailTemplate::query()->orderBy('name');
        if (! $user?->isAdmin()) {
            $catQuery->where('user_id', $user?->id);
            $contactQuery->where('user_id', $user?->id);
            $tplQuery->where('user_id', $user?->id);
        }

        return view('inbox', [
            'activeNav' => match ($folder) {
                'sent' => 'sent',
                'draft' => 'draft',
                default => 'home',
            },
            'folder' => $folder,
            'inboxCount' => $inboxCount,
            'sentCount' => $sentCount,
            'draftCount' => $draftCount,
            'resendEnabled' => $resendEnabled,
            'mailtrapEnabled' => $mailtrapEnabled,
            'activeDomainCanSend' => $activeDomainCanSend,
            'canSendFromActiveDomain' => ($resendEnabled || $mailtrapEnabled) && $activeDomainCanSend,
            'contactCategories' => $catQuery->get(),
            'contacts' => $contactQuery->get(['id', 'email', 'name', 'organization', 'position', 'phone']),
            'emailTemplates' => $tplQuery->get(['id', 'name', 'subject', 'body']),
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
                $att->delete();
            }
            $msg->delete();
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

    public function sendMessage(Request $request, ResendMailService $resend): RedirectResponse
    {
        $isDraftAction = $request->input('action') === 'draft';

        $validated = $request->validate([
            'address_id' => ['required', 'integer', 'exists:addresses,id'],
            'draft_id' => ['nullable', 'integer', 'exists:messages,id'],
            'to' => ['nullable', 'string', 'max:10000'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:contact_categories,id'],
            'contact_ids' => ['nullable', 'array'],
            'contact_ids.*' => ['integer', 'exists:contacts,id'],
            'subject' => [$isDraftAction ? 'nullable' : 'required', 'string', 'max:512'],
            'body' => [$isDraftAction ? 'nullable' : 'required', 'string', 'max:50000'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:5120'],
        ], [
            'subject.required' => 'Subjek email wajib diisi.',
            'body.required' => 'Isi pesan wajib diisi.',
            'attachments.*.max' => 'Ukuran maksimal tiap lampiran adalah 5 MB.',
        ]);

        $address = Address::query()->findOrFail($validated['address_id']);
        $user = $request->user();
        abort_unless($user?->isAdmin() || $address->user_id === $user?->id, 403);

        $disk = (string) config('tempmail.attachment_disk', 'local');
        $uploadedFiles = $request->file('attachments', []);
        if (! is_array($uploadedFiles)) {
            $uploadedFiles = [];
        }

        // Save Draft path
        if ($isDraftAction) {
            $draftData = [
                'address_id' => $address->id,
                'direction' => Message::DIRECTION_DRAFT,
                'from_addr' => $address->full_address,
                'to_addr' => Str::limit(trim((string) ($validated['to'] ?? '')), 315, ''),
                'subject' => trim((string) ($validated['subject'] ?? '')) ?: '(Tanpa Subjek)',
                'received_at' => now(),
                'text_body' => (string) ($validated['body'] ?? ''),
                'html_body' => nl2br(e((string) ($validated['body'] ?? ''))),
                'raw_size' => strlen((string) ($validated['body'] ?? '')),
                'is_read' => true,
            ];

            $draft = null;
            if (! empty($validated['draft_id'])) {
                $existing = Message::query()
                    ->where('id', (int) $validated['draft_id'])
                    ->where('address_id', $address->id)
                    ->where('direction', Message::DIRECTION_DRAFT)
                    ->first();
                if ($existing) {
                    $existing->update($draftData);
                    $draft = $existing;
                }
            }

            if (! $draft) {
                $draftData['idempotency_key'] = hash('sha256', 'draft:'.Str::uuid()->toString());
                $draft = Message::query()->create($draftData);
            }

            foreach ($uploadedFiles as $file) {
                $storedPath = $file->store('attachments/outbound', $disk);
                Attachment::query()->create([
                    'message_id' => $draft->id,
                    'filename' => $file->getClientOriginalName(),
                    'content_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => $file->getSize(),
                    'storage_path' => $storedPath,
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                ]);
            }

            return redirect()
                ->route('home', [
                    'address_id' => $address->id,
                    'folder' => 'draft',
                    'message' => $draft->id,
                ])
                ->with('toast', 'Draft email berhasil disimpan.');
        }

        if (! MailDomain::canDomainSend($address->domain)) {
            return redirect()
                ->route('home', ['address_id' => $address->id])
                ->withInput()
                ->with('error', "Domain {$address->domain} belum terdaftar atau belum terverifikasi di Resend. Pengiriman email dinonaktifkan untuk domain ini.");
        }

        // Collect recipients from typed input, selected categories, and selected contacts
        $recipients = [];

        $rawTo = (string) ($validated['to'] ?? '');
        if (trim($rawTo) !== '') {
            $parts = preg_split('/[\s,;]+/', $rawTo, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($parts as $part) {
                $email = strtolower(trim($part));
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $recipients[$email] = null;
                }
            }
        }

        if (! empty($validated['category_ids'])) {
            $catContacts = Contact::query()
                ->when(! $user?->isAdmin(), fn ($q) => $q->where('user_id', $user?->id))
                ->whereHas('categories', fn ($q) => $q->whereIn('contact_categories.id', $validated['category_ids']))
                ->get();
            foreach ($catContacts as $c) {
                $recipients[strtolower(trim($c->email))] = $c;
            }
        }

        if (! empty($validated['contact_ids'])) {
            $selContacts = Contact::query()
                ->when(! $user?->isAdmin(), fn ($q) => $q->where('user_id', $user?->id))
                ->whereIn('id', $validated['contact_ids'])
                ->get();
            foreach ($selContacts as $c) {
                $recipients[strtolower(trim($c->email))] = $c;
            }
        }

        if ($recipients === []) {
            return redirect()
                ->route('home', ['address_id' => $address->id])
                ->withInput()
                ->with('error', 'Masukkan minimal satu alamat email tujuan yang valid, atau pilih kategori/kontak.');
        }

        // Load Contact records for manually-typed emails so template variables still resolve
        $missingEmails = array_keys(array_filter($recipients, fn ($v) => $v === null));
        if ($missingEmails !== []) {
            $matched = Contact::query()
                ->when(! $user?->isAdmin(), fn ($q) => $q->where('user_id', $user?->id))
                ->whereIn('email', $missingEmails)
                ->get();
            foreach ($matched as $c) {
                $recipients[strtolower(trim($c->email))] = $c;
            }
        }

        // Prepare uploaded attachments for Resend & local storage
        $resendAttachments = [];
        $storedAttachmentsMeta = [];
        foreach ($uploadedFiles as $file) {
            $content = file_get_contents($file->getRealPath());
            $filename = $file->getClientOriginalName();
            if ($content !== false) {
                $resendAttachments[] = [
                    'filename' => $filename,
                    'content' => base64_encode($content),
                ];
            }
            $storedPath = $file->store('attachments/outbound', $disk);
            $storedAttachmentsMeta[] = [
                'filename' => $filename,
                'content_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
                'storage_path' => $storedPath,
                'sha256' => hash_file('sha256', $file->getRealPath()),
            ];
        }

        $mailtrapCfg = MailtrapMailService::resolveConfig();
        $resendCfg = ResendMailService::resolveConfig();
        $useMailtrap = $mailtrapCfg['enabled'] && $mailtrapCfg['api_key'] !== '';
        $fromAddress = $address->full_address;
        $fromName = ($useMailtrap ? $mailtrapCfg['default_from_name'] : $resendCfg['default_from_name']) !== ''
            ? ($useMailtrap ? $mailtrapCfg['default_from_name'] : $resendCfg['default_from_name'])
            : ($address->label ?: '');
        $fromHeader = $fromName !== '' ? "{$fromName} <{$fromAddress}>" : $fromAddress;

        $sentCount = 0;
        $failed = [];
        $lastMessageId = null;

        foreach ($recipients as $toEmail => $contact) {
            $renderedSubject = EmailTemplate::renderVariables(trim((string) $validated['subject']), $contact, $toEmail);
            $renderedText = EmailTemplate::renderVariables((string) $validated['body'], $contact, $toEmail);
            $renderedHtml = nl2br(e($renderedText));

            try {
                $sendPayload = [
                    'from' => $fromHeader,
                    'to' => $toEmail,
                    'subject' => $renderedSubject,
                    'text' => $renderedText,
                    'html' => $renderedHtml,
                    'reply_to' => $fromAddress,
                ];
                if ($resendAttachments !== []) {
                    $sendPayload['attachments'] = $resendAttachments;
                }

                $provider = $useMailtrap ? 'mailtrap' : 'resend';
                $result = $useMailtrap
                    ? app(MailtrapMailService::class)->send($sendPayload)
                    : $resend->send($sendPayload);

                $now = now();
                $message = Message::query()->create([
                    'address_id' => $address->id,
                    'direction' => Message::DIRECTION_OUTBOUND,
                    'idempotency_key' => hash('sha256', 'outbound:'.Str::uuid()->toString()),
                    'provider_message_id' => $result['id'],
                    'provider' => $provider,
                    'from_addr' => $fromAddress,
                    'to_addr' => $toEmail,
                    'subject' => $renderedSubject,
                    'received_at' => $now,
                    'sent_at' => $now,
                    'text_body' => $renderedText,
                    'html_body' => $renderedHtml,
                    'raw_size' => strlen($renderedText),
                    'is_read' => true,
                ]);

                foreach ($storedAttachmentsMeta as $meta) {
                    Attachment::query()->create(array_merge($meta, ['message_id' => $message->id]));
                }

                $lastMessageId = $message->id;
                $sentCount++;
            } catch (Throwable $e) {
                $failed[] = "{$toEmail} ({$e->getMessage()})";
            }
        }

        if ($sentCount === 0) {
            return redirect()
                ->route('home', ['address_id' => $address->id])
                ->withInput()
                ->with('error', 'Gagal mengirim email: '.implode('; ', array_slice($failed, 0, 3)));
        }

        // Remove draft if this send originated from a saved draft
        if (! empty($validated['draft_id'])) {
            Message::query()
                ->where('id', (int) $validated['draft_id'])
                ->where('address_id', $address->id)
                ->where('direction', Message::DIRECTION_DRAFT)
                ->delete();
        }

        $redirect = redirect()->route('home', [
            'address_id' => $address->id,
            'folder' => 'sent',
            'message' => $lastMessageId,
        ]);

        if ($failed !== []) {
            return $redirect->with('toast', "Berhasil mengirim {$sentCount} email, namun ".count($failed).' gagal.');
        }

        return $redirect->with(
            'toast',
            $sentCount === 1
                ? 'Email berhasil dikirim ke '.array_key_first($recipients).'.'
                : "Berhasil mengirim {$sentCount} email."
        );
    }

    public function pollMessages(Request $request, Address $address): JsonResponse
    {
        abort_unless($request->user()?->isAdmin() || $address->user_id === $request->user()?->id, 403);

        $latest = $address->messages()
            ->where('direction', Message::DIRECTION_INBOUND)
            ->select(['id', 'from_addr', 'subject', 'received_at', 'is_read', 'detected_otp'])
            ->limit(30)
            ->get();

        return response()->json([
            'ok' => true,
            'count' => $address->messages()->where('direction', Message::DIRECTION_INBOUND)->count(),
            'latest_id' => $latest->first()?->id,
            'messages' => $latest,
        ]);
    }
}
