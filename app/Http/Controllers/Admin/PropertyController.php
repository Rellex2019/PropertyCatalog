<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ImageHelper;
use App\Helpers\ImageVariantHelper;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyGroup;
use App\Models\PropertyImage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    private const STATUSES = ['Опубликован', 'Скрыт', 'Продан'];

    private const TYPES = ['Квартира', 'Апартаменты', 'Дом', 'Таунхаус', 'Коммерческая', 'Земельный участок', 'Гараж/паркинг'];

    public function index(Request $request): Response
    {
        $query = Property::query()->with(['images', 'groups']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('group') && $request->group !== 'all') {
            $group = $request->group;
            $query->whereHas('groups', function ($q) use ($group) {
                if (is_numeric($group)) {
                    $q->where('property_groups.id', (int) $group);
                } else {
                    $q->where('property_groups.name', 'like', "%{$group}%");
                }
            });
        }

        $sortField = $request->sort_field ?? 'created_at';
        $sortDirection = $request->sort_direction ?? 'desc';
        $query->orderBy($sortField, $sortDirection);

        $properties = $query->paginate(15)->withQueryString();

        $statistics = [
            'total' => Property::count(),
            'active' => Property::where('status', 'Опубликован')->count(),
            'hidden' => Property::where('status', 'Скрыт')->count(),
            'sold' => Property::where('status', 'Продан')->count(),
            'featured' => Property::where('is_featured', true)->count(),
            'types' => Property::select('type')->distinct()->pluck('type'),
            'statuses' => self::STATUSES,
        ];

        return Inertia::render('Admin/Properties/Index', [
            'properties' => $properties,
            'statistics' => $statistics,
            'filters' => $request->only(['search', 'type', 'status', 'group']),
            'groups' => PropertyGroup::orderBy('name')->get(['id', 'name']),
            'sort' => [
                'field' => $sortField,
                'direction' => $sortDirection,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Properties/Create', [
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
            'regions' => config('regions_ru'),
            'groups' => PropertyGroup::orderBy('name')->get(['id', 'name']),
            'amenitiesList' => [
                'Балкон', 'Лифт', 'Паркинг', 'Охрана', 'Детская площадка', 'Консьерж', 'Бассейн', 'Терраса',
                'Wi-Fi', 'Кондиционер', 'Мебель', 'Гараж', 'Сауна', 'Умный дом', 'Камин', 'Панорамный вид',
                'Кладовка', 'Вид на море',
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateProperty($request);
        $imageSettings = $this->validatedImageSettings($request, 'image_settings');
        $gallerySettings = $this->validatedGallerySettings($request);

        $validated['seo_title'] = filled($validated['seo_title'] ?? null) ? trim((string) $validated['seo_title']) : null;

        $groupIds = $this->validatedGroupIds($request);
        DB::transaction(function () use ($request, $validated, $imageSettings, $gallerySettings, $groupIds) {
            $property = Property::create($validated);
            $property->groups()->sync($groupIds);

            $sort = 0;
            $mainFingerprint = null;
            if ($request->hasFile('image')) {
                $mainFile = $request->file('image');
                $mainFingerprint = $this->fileFingerprint($mainFile);
                $this->storePropertyImage($property, $mainFile, $imageSettings, $sort++, true);
            }

            $mainIndex = $this->requestedMainGalleryIndex($request, $gallerySettings);
            $createdMainId = null;
            if ($request->hasFile('images')) {
                $seen = [];
                foreach ($request->file('images') as $index => $file) {
                    $fingerprint = $this->fileFingerprint($file);
                    if (($mainFingerprint && $fingerprint === $mainFingerprint) || isset($seen[$fingerprint])) {
                        continue;
                    }
                    $seen[$fingerprint] = true;
                    $settings = $gallerySettings[$index] ?? [];
                    $isMain = ($mainIndex !== null && $mainIndex === (int) $index);
                    $requestedSort = $settings['sort_order'] ?? null;
                    $sortOrder = is_numeric($requestedSort) ? (int) $requestedSort : $sort++;
                    $created = $this->storePropertyImage($property, $file, $settings, $sortOrder, $isMain);
                    if ($isMain) $createdMainId = $created->id;
                }
            }

            if ($createdMainId) {
                $property->images()->where('id', '!=', $createdMainId)->update(['is_main' => false]);
            }

            $this->ensureMainImage($property);
            $this->normalizeSort($property);
        });

        return redirect()->route('admin.properties.index')->with('success', 'Объект успешно создан');
    }

    public function edit(Property $property): Response
    {
        $property->load('images', 'groups');

        return Inertia::render('Admin/Properties/Edit', [
            'property' => $property,
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
            'regions' => config('regions_ru'),
            'groups' => PropertyGroup::orderBy('name')->get(['id', 'name']),
            'amenitiesList' => [
                'Балкон', 'Лифт', 'Паркинг', 'Охрана', 'Детская площадка', 'Консьерж', 'Бассейн', 'Терраса',
                'Wi-Fi', 'Кондиционер', 'Мебель', 'Гараж', 'Сауна', 'Умный дом', 'Камин', 'Панорамный вид',
                'Кладовка', 'Вид на море',
            ],
        ]);
    }

    public function update(Request $request, Property $property)
    {
        $validated = $this->validateProperty($request);
        $imageSettings = $this->validatedImageSettings($request, 'image_settings');
        $gallerySettings = $this->validatedGallerySettings($request);
        $existingSettings = $this->validatedExistingImageSettings($request);

        $validated['seo_title'] = filled($validated['seo_title'] ?? null) ? trim((string) $validated['seo_title']) : null;

        $groupIds = $this->validatedGroupIds($request);
        DB::transaction(function () use ($request, $property, $validated, $imageSettings, $gallerySettings, $existingSettings, $groupIds) {
            $property->update($validated);
            $property->groups()->sync($groupIds);
            $property->load('images');

            // Update settings for existing images (order may include new images later)
            $maxExistingSort = 0;
            $selectedExistingMainId = null;
            foreach ($property->images as $img) {
                $settings = $existingSettings[$img->id] ?? null;
                if (! $settings) {
                    $maxExistingSort = max($maxExistingSort, (int) $img->sort_order);
                    continue;
                }
                $maxExistingSort = max($maxExistingSort, (int) $settings['sort_order']);
                $isMain = filter_var($settings['is_main'] ?? false, FILTER_VALIDATE_BOOLEAN);
                if ($isMain) {
                    $selectedExistingMainId = $img->id;
                }
                $img->update([
                    'width' => $settings['width'],
                    'height' => $settings['height'],
                    'object_position' => $settings['object_position'],
                    'frame_x' => $settings['frame_x'] ?? null,
                    'frame_y' => $settings['frame_y'] ?? null,
                    'frame_w' => $settings['frame_w'] ?? null,
                    'frame_h' => $settings['frame_h'] ?? null,
                    'sort_order' => $settings['sort_order'],
                    'is_main' => $isMain,
                ]);
            }
            if ($selectedExistingMainId) {
                $property->images()->where('id', '!=', $selectedExistingMainId)->update(['is_main' => false]);
            }

            // Delete selected existing images
            $deleteIds = collect($request->input('delete_image_ids', []))
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if (! empty($deleteIds)) {
                $toDelete = $property->images()->whereIn('id', $deleteIds)->get();
                foreach ($toDelete as $img) {
                    ImageVariantHelper::deleteAll($img->image, $img->thumbnail, $img->preview);
                    $img->delete();
                }
            }

            $property->load('images');
            $sortBase = max(((int) $property->images()->max('sort_order')) + 1, $maxExistingSort + 1);

            $mainFingerprint = null;
            // backward compat: explicit main image replacement
            if ($request->hasFile('image')) {
                $mainFile = $request->file('image');
                $mainFingerprint = $this->fileFingerprint($mainFile);
                $currentMain = $property->images()->where('is_main', true)->first() ?? $property->images()->orderBy('sort_order')->first();
                if ($currentMain) {
                    ImageVariantHelper::deleteAll($currentMain->image, $currentMain->thumbnail, $currentMain->preview);
                    $currentMain->delete();
                }
                $this->storePropertyImage($property, $mainFile, $imageSettings, 0, true);
                $selectedExistingMainId = null;
            }

            $requestedMainNewIndex = $this->requestedMainGalleryIndex($request, $gallerySettings);
            $createdMainId = null;
            if ($request->hasFile('images')) {
                $seen = [];
                $nextAppendSort = $sortBase;
                foreach ($request->file('images') as $index => $file) {
                    $fingerprint = $this->fileFingerprint($file);
                    if (($mainFingerprint && $fingerprint === $mainFingerprint) || isset($seen[$fingerprint])) {
                        continue;
                    }
                    $seen[$fingerprint] = true;
                    $isMain = ($requestedMainNewIndex !== null && $requestedMainNewIndex === (int) $index);
                    $settings = $gallerySettings[$index] ?? [];
                    $requestedSort = $settings['sort_order'] ?? null;
                    $sortOrder = is_numeric($requestedSort) ? (int) $requestedSort : $nextAppendSort++;
                    $created = $this->storePropertyImage($property, $file, $settings, $sortOrder, $isMain);
                    if ($isMain) {
                        $createdMainId = $created->id;
                    }
                }
            }

            // If a newly added/existing image was selected as main, clear previous main flags.
            if ($createdMainId) {
                $property->images()->where('id', '!=', $createdMainId)->update(['is_main' => false]);
            } elseif ($selectedExistingMainId) {
                $property->images()->where('id', '!=', $selectedExistingMainId)->update(['is_main' => false]);
            }
            $this->ensureMainImage($property);
            $this->normalizeSort($property);
        });

        return redirect()->route('admin.properties.index')->with('success', 'Объект успешно обновлён!');
    }

    public function destroy(Property $property)
    {
        $property->load('images');
        foreach ($property->images as $img) {
            ImageVariantHelper::deleteAll($img->image, $img->thumbnail, $img->preview);
        }
        $property->delete();

        return redirect()->route('admin.properties.index')->with('success', 'Объект успешно удалён!');
    }

    public function toggleFeatured(Property $property)
    {
        $property->update([
            'is_featured' => ! $property->is_featured,
        ]);

        $status = $property->is_featured ? 'добавлен в избранное' : 'удалён из избранного';

        return back()->with('success', "Объект успешно {$status}!");
    }

    private function fileFingerprint(UploadedFile $file): string
    {
        $path = $file->getRealPath();
        if (is_string($path) && $path !== '' && is_file($path)) {
            $hash = @sha1_file($path);
            if (is_string($hash) && $hash !== '') {
                return $hash;
            }
        }

        return implode('|', [
            (string) $file->getClientOriginalName(),
            (string) $file->getSize(),
            (string) $file->getClientOriginalExtension(),
        ]);
    }

    private function validateProperty(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'seo_title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'region' => ['required', 'string', Rule::in(config('regions_ru'))],
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'area' => 'nullable|numeric|min:0|required_without:land_area',
            'land_area' => 'nullable|numeric|min:0|required_without:area',
            'discount_price' => 'nullable|numeric|min:0|lt:price',
            'rooms' => 'nullable|integer|min:0',
            'floor' => 'required|integer|min:0',
            'total_floors' => 'required|integer|min:0',
            'type' => ['required', 'string', Rule::in(self::TYPES)],
            'status' => ['required', Rule::in(self::STATUSES)],
            'image' => 'nullable|image|max:10240',
            'image_settings.width' => 'nullable|integer|min:200|max:3000',
            'image_settings.height' => 'nullable|integer|min:200|max:3000',
            'image_settings.object_position' => 'nullable|string|max:50',
            'images' => 'nullable|array',
            'images.*' => 'image|max:10240',
            'images_settings' => 'nullable|array',
            'images_settings.*.width' => 'nullable|integer|min:200|max:3000',
            'images_settings.*.height' => 'nullable|integer|min:200|max:3000',
            'images_settings.*.object_position' => 'nullable|string|max:50',
            'images_settings.*.is_main' => 'nullable|boolean',
            'existing_images' => 'nullable|array',
            'existing_images.*.id' => 'required|integer',
            'existing_images.*.width' => 'nullable|integer|min:200|max:3000',
            'existing_images.*.height' => 'nullable|integer|min:200|max:3000',
            'existing_images.*.object_position' => 'nullable|string|max:50',
            'existing_images.*.sort_order' => 'nullable|integer|min:0|max:9999',
            'existing_images.*.is_main' => 'nullable|boolean',
            'existing_images.*.frame_x' => 'nullable|numeric|min:0|max:100',
            'existing_images.*.frame_y' => 'nullable|numeric|min:0|max:100',
            'existing_images.*.frame_w' => 'nullable|numeric|min:0|max:100',
            'existing_images.*.frame_h' => 'nullable|numeric|min:0|max:100',
            'delete_image_ids' => 'nullable|array',
            'delete_image_ids.*' => 'integer',
            'amenities' => 'nullable|array',
            'group_ids' => 'nullable|array',
            'group_ids.*' => 'integer|exists:property_groups,id',
            'is_featured' => 'boolean',
            'published_at' => 'nullable|date',
        ]);

        unset(
            $validated['image'],
            $validated['images'],
            $validated['image_settings'],
            $validated['images_settings'],
            $validated['existing_images'],
            $validated['delete_image_ids'],
            $validated['group_ids'],
        );

        if (isset($validated['amenities'])) {
            $validated['amenities'] = array_values($validated['amenities']);
        }
        if (empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        return $validated;
    }

    private function validatedImageSettings(Request $request, string $key): array
    {
        return $this->normalizeImageSettings((array) $request->input($key, []));
    }

    private function validatedGallerySettings(Request $request): array
    {
        $settings = $request->input('images_settings', []);
        if (! is_array($settings)) {
            return [];
        }

        $normalized = [];
        foreach ($settings as $index => $item) {
            $itemArr = is_array($item) ? $item : [];
            $row = $this->normalizeImageSettings($itemArr);
            $row['sort_order'] = isset($itemArr['sort_order']) && is_numeric($itemArr['sort_order']) ? (int) $itemArr['sort_order'] : null;
            $normalized[$index] = $row;
        }

        return $normalized;
    }

    private function requestedMainGalleryIndex(Request $request, array $gallerySettings): ?int
    {
        foreach ($gallerySettings as $index => $item) {
            if (! empty($item['is_main'])) {
                return (int) $index;
            }
        }

        $raw = $request->input('main_new_image_index');
        if (is_numeric($raw) && $request->hasFile('images')) {
            return (int) $raw;
        }

        return null;
    }

    private function validatedExistingImageSettings(Request $request): array
    {
        $items = $request->input('existing_images', []);
        if (! is_array($items)) {
            return [];
        }

        $result = [];
        foreach ($items as $item) {
            if (! is_array($item) || ! isset($item['id']) || ! is_numeric($item['id'])) {
                continue;
            }
            $id = (int) $item['id'];
            $base = $this->normalizeImageSettings($item);
            $base['sort_order'] = max(0, min(9999, (int) ($item['sort_order'] ?? 0)));
            $base['is_main'] = filter_var($item['is_main'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $result[$id] = $base;
        }

        return $result;
    }

    private function normalizeImageSettings(array $settings): array
    {
        $width = (int) ($settings['width'] ?? 1200);
        $height = (int) ($settings['height'] ?? 800);
        $position = trim((string) ($settings['object_position'] ?? '50% 50%'));

        $width = max(200, min(3000, $width));
        $height = max(200, min(3000, $height));

        if ($position === '' || ! preg_match('/^[\d.%\s\-a-zA-Z]+$/', $position)) {
            $position = '50% 50%';
        }

        $frame = [];
        foreach (['frame_x', 'frame_y', 'frame_w', 'frame_h'] as $k) {
            $v = $settings[$k] ?? null;
            $frame[$k] = (is_numeric($v) && $v >= 0 && $v <= 100) ? round((float) $v, 4) : null;
        }

        return [
            'width' => $width,
            'height' => $height,
            'object_position' => $position,
            'is_main' => filter_var($settings['is_main'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'frame_x' => $frame['frame_x'],
            'frame_y' => $frame['frame_y'],
            'frame_w' => $frame['frame_w'],
            'frame_h' => $frame['frame_h'],
        ];
    }

    private function storePropertyImage(Property $property, UploadedFile $file, array $settings, int $sortOrder, bool $isMain): PropertyImage
    {
        $path = $file->store('properties', 'public');
        $processed = ImageVariantHelper::processStoredImage($path);
        $normalized = $this->normalizeImageSettings($settings);

        return $property->images()->create([
            'image' => ImageHelper::getStorageUrl((string) ($processed['image'] ?? $path)),
            'thumbnail' => ! empty($processed['thumbnail']) ? ImageHelper::getStorageUrl((string) $processed['thumbnail']) : null,
            'preview' => ! empty($processed['preview']) ? ImageHelper::getStorageUrl((string) $processed['preview']) : null,
            'sort_order' => $sortOrder,
            'width' => $normalized['width'],
            'height' => $normalized['height'],
            'object_position' => $normalized['object_position'],
            'frame_x' => $normalized['frame_x'],
            'frame_y' => $normalized['frame_y'],
            'frame_w' => $normalized['frame_w'],
            'frame_h' => $normalized['frame_h'],
            'is_main' => $isMain,
        ]);
    }

    private function ensureMainImage(Property $property): void
    {
        $images = $property->images()->orderBy('sort_order')->orderBy('id')->get();
        if ($images->isEmpty()) {
            return;
        }

        $mains = $images->where('is_main', true);
        if ($mains->count() === 1) {
            return;
        }

        $property->images()->update(['is_main' => false]);
        $first = $images->first();
        $first->update(['is_main' => true]);
    }

    private function validatedGroupIds(Request $request): array
    {
        $ids = $request->input('group_ids', []);
        if (!is_array($ids)) return [];
        return collect($ids)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeSort(Property $property): void
    {
        $images = $property->images()->orderBy('sort_order')->orderBy('id')->get();
        foreach ($images as $index => $img) {
            if ((int) $img->sort_order !== $index) {
                $img->update(['sort_order' => $index]);
            }
        }
    }
}
