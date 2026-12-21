<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttributeRequest;
use App\Models\Concern;
use App\Models\Ingredient;
use App\Models\SkinType;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * One controller for the three small catalog attribute lists:
 * ingredients, skin types and concerns (homepage "collections").
 */
class AttributeController extends Controller
{
    public const TYPES = [
        'ingredients' => ['model' => Ingredient::class, 'label' => 'Ingredients', 'singular' => 'Ingredient', 'fields' => ['benefit', 'description', 'image', 'is_featured']],
        'skin-types' => ['model' => SkinType::class, 'label' => 'Skin types', 'singular' => 'Skin type', 'fields' => ['description']],
        'concerns' => ['model' => Concern::class, 'label' => 'Concerns & collections', 'singular' => 'Concern', 'fields' => ['tagline', 'description', 'image', 'is_featured']],
    ];

    public function __construct(protected MediaService $media)
    {
    }

    public function index(string $type): View
    {
        $config = $this->config($type);

        return view('admin.attributes.index', [
            'type' => $type,
            'config' => $config,
            'types' => self::TYPES,
            'items' => $config['model']::query()->withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function store(AttributeRequest $request, string $type): RedirectResponse
    {
        $config = $this->config($type);
        $this->save(new $config['model'], $request, $config);

        return back()->with('success', $config['singular'].' created.');
    }

    public function update(AttributeRequest $request, string $type, int $id): RedirectResponse
    {
        $config = $this->config($type);
        $this->save($config['model']::findOrFail($id), $request, $config);

        return back()->with('success', $config['singular'].' updated.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $config = $this->config($type);
        $item = $config['model']::findOrFail($id);

        if (in_array('image', $config['fields'], true)) {
            $this->media->deletePublic($item->image);
        }

        $item->delete(); // pivot rows are removed by ON DELETE CASCADE

        return back()->with('success', $config['singular'].' deleted.');
    }

    protected function config(string $type): array
    {
        abort_unless(array_key_exists($type, self::TYPES), 404);

        return self::TYPES[$type];
    }

    protected function save(Model $item, AttributeRequest $request, array $config): void
    {
        $data = $request->validated();
        $item->name = $data['name'];

        if (! $item->exists || $item->isDirty('name')) {
            $item->slug = $this->uniqueSlug($config['model'], $data['name'], $item->getKey());
        }

        foreach (['benefit', 'tagline', 'description'] as $field) {
            if (in_array($field, $config['fields'], true)) {
                $item->{$field} = $data[$field] ?? null;
            }
        }

        if (in_array('is_featured', $config['fields'], true)) {
            $item->is_featured = $request->boolean('is_featured');
        }

        if (in_array('image', $config['fields'], true)) {
            $item->image = $this->media->replaceImage($request->file('image'), $item->image, 'attributes');
        }

        $item->save();
    }

    protected function uniqueSlug(string $model, string $name, ?int $ignoreId): string
    {
        $base = Str::slug($name) ?: 'item';
        $slug = $base;
        $i = 2;

        while ($model::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
