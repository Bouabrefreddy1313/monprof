<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\TagRequest;
use App\Models\Marketing\Liste;
use App\Models\Marketing\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Page « Tags & listes » et CRUD des tags (les listes : ListeController).
 */
class TagController extends Controller
{
    public function index(): View
    {
        return view('marketing.tags.index', [
            'tags' => Tag::withCount('contacts')->orderBy('nom')->get(),
            'listes' => Liste::withCount('contacts')->orderBy('nom')->get(),
        ]);
    }

    public function store(TagRequest $request): RedirectResponse
    {
        $tag = Tag::create($request->validated());

        return redirect()->route('marketing.tags.index')->with('succes', 'Tag « ' . $tag->nom . ' » créé.');
    }

    public function update(TagRequest $request, Tag $tag): RedirectResponse
    {
        $tag->update($request->validated());

        return redirect()->route('marketing.tags.index')->with('succes', 'Tag « ' . $tag->nom . ' » modifié.');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $tag->delete();

        return redirect()->route('marketing.tags.index')->with('succes', 'Tag « ' . $tag->nom . ' » supprimé (les contacts sont conservés).');
    }
}
