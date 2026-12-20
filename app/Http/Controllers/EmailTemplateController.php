<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailTemplateController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = EmailTemplate::query()->orderBy('name');
        if (! $user?->isAdmin()) {
            $query->where('user_id', $user?->id);
        }

        return view('templates', [
            'activeNav' => 'templates',
            'templates' => $query->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:512'],
            'body' => ['required', 'string', 'max:50000'],
        ]);

        EmailTemplate::query()->create([
            'user_id' => $request->user()?->id,
            'name' => trim((string) $validated['name']),
            'subject' => trim((string) $validated['subject']),
            'body' => (string) $validated['body'],
        ]);

        return redirect()->route('templates.index')->with('toast', "Template \"{$validated['name']}\" berhasil disimpan.");
    }

    public function update(Request $request, EmailTemplate $template): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin() || $template->user_id === $request->user()?->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:512'],
            'body' => ['required', 'string', 'max:50000'],
        ]);

        $template->update([
            'name' => trim((string) $validated['name']),
            'subject' => trim((string) $validated['subject']),
            'body' => (string) $validated['body'],
        ]);

        return redirect()->route('templates.index')->with('toast', "Template \"{$template->name}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, EmailTemplate $template): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin() || $template->user_id === $request->user()?->id, 403);
        $name = $template->name;
        $template->delete();

        return redirect()->route('templates.index')->with('toast', "Template \"{$name}\" telah dihapus.");
    }
}
