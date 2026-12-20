<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ContactCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('category_id', 0);

        $catQuery = ContactCategory::query()->withCount('contacts')->orderBy('name');
        if (! $user?->isAdmin()) {
            $catQuery->where('user_id', $user?->id);
        }
        $categories = $catQuery->get();

        $contactQuery = Contact::query()->with('categories');
        if (! $user?->isAdmin()) {
            $contactQuery->where('user_id', $user?->id);
        }

        if ($search !== '') {
            $contactQuery->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('organization', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }

        if ($categoryId > 0) {
            $contactQuery->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('contact_categories.id', $categoryId);
            });
        }

        $contacts = $contactQuery->orderBy('name')->orderBy('email')->get();

        return view('contacts', [
            'activeNav' => 'contacts',
            'categories' => $categories,
            'contacts' => $contacts,
            'search' => $search,
            'selectedCategoryId' => $categoryId,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        ContactCategory::query()->create([
            'user_id' => $request->user()?->id,
            'name' => trim((string) $validated['name']),
            'color' => $validated['color'] ?? 'orange',
        ]);

        return redirect()->route('contacts.index')->with('toast', "Kategori \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function destroyCategory(Request $request, ContactCategory $category): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin() || $category->user_id === $request->user()?->id, 403);
        $name = $category->name;
        $category->delete();

        return redirect()->route('contacts.index')->with('toast', "Kategori \"{$name}\" telah dihapus.");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:320'],
            'name' => ['nullable', 'string', 'max:150'],
            'organization' => ['nullable', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:contact_categories,id'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $contact = Contact::query()->create([
            'user_id' => $request->user()?->id,
            'email' => strtolower(trim((string) $validated['email'])),
            'name' => ! empty($validated['name']) ? trim((string) $validated['name']) : null,
            'organization' => ! empty($validated['organization']) ? trim((string) $validated['organization']) : null,
            'position' => ! empty($validated['position']) ? trim((string) $validated['position']) : null,
            'phone' => ! empty($validated['phone']) ? trim((string) $validated['phone']) : null,
            'notes' => ! empty($validated['notes']) ? trim((string) $validated['notes']) : null,
        ]);

        if (! empty($validated['category_ids'])) {
            $contact->categories()->sync($validated['category_ids']);
        }

        return redirect()->route('contacts.index')->with('toast', "Kontak {$contact->email} berhasil ditambahkan.");
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin() || $contact->user_id === $request->user()?->id, 403);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:320'],
            'name' => ['nullable', 'string', 'max:150'],
            'organization' => ['nullable', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:contact_categories,id'],
        ]);

        $contact->update([
            'email' => strtolower(trim((string) $validated['email'])),
            'name' => ! empty($validated['name']) ? trim((string) $validated['name']) : null,
            'organization' => ! empty($validated['organization']) ? trim((string) $validated['organization']) : null,
            'position' => ! empty($validated['position']) ? trim((string) $validated['position']) : null,
            'phone' => ! empty($validated['phone']) ? trim((string) $validated['phone']) : null,
            'notes' => ! empty($validated['notes']) ? trim((string) $validated['notes']) : null,
        ]);

        $contact->categories()->sync($validated['category_ids'] ?? []);

        return redirect()->route('contacts.index')->with('toast', "Kontak {$contact->email} berhasil diperbarui.");
    }

    public function destroy(Request $request, Contact $contact): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin() || $contact->user_id === $request->user()?->id, 403);
        $email = $contact->email;
        $contact->delete();

        return redirect()->route('contacts.index')->with('toast', "Kontak {$email} telah dihapus.");
    }

    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-database-email.csv"',
        ];

        return response()->stream(function () {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['email', 'name', 'organization', 'position', 'phone', 'categories', 'notes']);
            fputcsv($out, ['budi@damaijaya.my.id', 'Budi Santoso', 'PT Damai Jaya', 'Manajer', '081234567890', 'Klien;VIP', 'Contoh kontak 1']);
            fputcsv($out, ['siti@contoh.com', 'Siti Rahma', 'CV Maju Bersama', 'Staff', '085612345678', 'Mitra', 'Contoh kontak 2']);
            fclose($out);
        }, 200, $headers);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'default_category_ids' => ['nullable', 'array'],
            'default_category_ids.*' => ['integer', 'exists:contact_categories,id'],
        ], [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.mimes' => 'Format file harus CSV (.csv atau .txt).',
        ]);

        $path = $request->file('file')->getRealPath();
        $raw = (string) file_get_contents($path);
        // Strip UTF-8 BOM if present
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];

        if (count($lines) < 2) {
            return redirect()->route('contacts.index')->with('error', 'File CSV kosong atau tidak memiliki baris data.');
        }

        $firstLine = $lines[0];
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($firstLine, $delimiter));

        $userId = $request->user()?->id;
        $defaultCatIds = array_map('intval', $request->input('default_category_ids', []));

        $created = 0;
        $updated = 0;
        $skipped = 0;

        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }

            $cols = str_getcsv($line, $delimiter);
            $row = [];
            foreach ($header as $idx => $key) {
                $row[$key] = isset($cols[$idx]) ? trim((string) $cols[$idx]) : '';
            }

            $email = strtolower($row['email'] ?? '');
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                continue;
            }

            $payload = [
                'name' => ($row['name'] ?? $row['nama'] ?? '') !== '' ? ($row['name'] ?? $row['nama']) : null,
                'organization' => ($row['organization'] ?? $row['organisasi'] ?? '') !== '' ? ($row['organization'] ?? $row['organisasi']) : null,
                'position' => ($row['position'] ?? $row['jabatan'] ?? '') !== '' ? ($row['position'] ?? $row['jabatan']) : null,
                'phone' => ($row['phone'] ?? $row['telepon'] ?? '') !== '' ? ($row['phone'] ?? $row['telepon']) : null,
                'notes' => ($row['notes'] ?? $row['catatan'] ?? '') !== '' ? ($row['notes'] ?? $row['catatan']) : null,
            ];

            $existing = Contact::query()
                ->where('user_id', $userId)
                ->where('email', $email)
                ->first();

            if ($existing) {
                $existing->update(array_filter($payload, fn ($v) => $v !== null));
                $contact = $existing;
                $updated++;
            } else {
                $contact = Contact::query()->create(array_merge($payload, [
                    'user_id' => $userId,
                    'email' => $email,
                ]));
                $created++;
            }

            $catIds = $defaultCatIds;
            $rawCats = $row['categories'] ?? $row['kategori'] ?? '';
            if ($rawCats !== '') {
                $catNames = preg_split('/[;|,]/', $rawCats, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($catNames as $cn) {
                    $name = trim($cn);
                    if ($name === '') {
                        continue;
                    }
                    $cat = ContactCategory::query()->firstOrCreate(
                        ['user_id' => $userId, 'name' => $name],
                        ['color' => 'orange']
                    );
                    $catIds[] = $cat->id;
                }
            }

            if ($catIds !== []) {
                $contact->categories()->syncWithoutDetaching(array_unique($catIds));
            }
        }

        return redirect()
            ->route('contacts.index')
            ->with('toast', "Import selesai: {$created} kontak baru, {$updated} diperbarui, {$skipped} dilewati.");
    }
}
