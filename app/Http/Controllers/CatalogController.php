<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Shared add / rename / delete for the simple "name only" lists (categories and brands). */
abstract class CatalogController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function label(): string;      // "Category"

    abstract protected function plural(): string;     // "Categories"

    abstract protected function routeBase(): string;  // "categories"

    public function index()
    {
        $model = $this->model();

        return view('catalog.index', [
            'items'     => $model::withCount('products')->orderBy('name')->get(),
            'label'     => $this->label(),
            'plural'    => $this->plural(),
            'routeBase' => $this->routeBase(),
        ]);
    }

    public function store(Request $r)
    {
        $r->merge(['name' => trim((string) $r->input('name'))]);
        $table = (new ($this->model()))->getTable();

        $data = $r->validate(['name' => ['required', 'string', 'max:100', Rule::unique($table, 'name')]], [
            'name.unique' => "This {$this->lower()} already exists.",
        ]);

        $this->model()::create($data);

        return back()->with('success', "{$this->label()} \"{$data['name']}\" added.");
    }

    public function update(Request $r, int $id)
    {
        $item = $this->model()::findOrFail($id);
        $r->merge(['name' => trim((string) $r->input('name'))]);

        $data = $r->validate(['name' => ['required', 'string', 'max:100', Rule::unique($item->getTable(), 'name')->ignore($item->id)]], [
            'name.unique' => "Another {$this->lower()} already uses this name.",
        ]);

        $item->update($data);

        return back()->with('success', "{$this->label()} renamed to \"{$data['name']}\".");
    }

    public function destroy(int $id)
    {
        $item = $this->model()::findOrFail($id);

        // Deleted products still point at their category/brand, so count them too.
        if ($item->products()->withTrashed()->exists()) {
            return back()->with('error', "\"{$item->name}\" can't be deleted because products still use it. Move those products to another {$this->lower()} first.");
        }

        $item->delete();

        return back()->with('success', "{$this->label()} \"{$item->name}\" deleted.");
    }

    private function lower(): string
    {
        return strtolower($this->label());
    }
}
