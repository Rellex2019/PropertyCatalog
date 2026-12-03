<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ImageHelper;
use App\Helpers\ImageVariantHelper;
use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    private const STATUSES = ['Продается', 'Продано'];

    private const TYPES = ['Квартира', 'Студия', 'Апартаменты', 'Дом', 'Таунхаус', 'Коммерческая', 'Земельный участок'];

    /**
     * Список объектов недвижимости
     */
    public function index(Request $request): Response
    {
        $query = Property::query();

        // Поиск
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        // Фильтр по типу
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // Фильтр по статусу
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Сортировка
        $sortField = $request->sort_field ?? 'created_at';
        $sortDirection = $request->sort_direction ?? 'desc';
        $query->orderBy($sortField, $sortDirection);

        $properties = $query->paginate(15)
            ->withQueryString();

        // Статистика
        $statistics = [
            'total' => Property::count(),
            'active' => Property::where('is_active', true)->count(),
            'featured' => Property::where('is_featured', true)->count(),
            'types' => Property::select('type')->distinct()->pluck('type'),
            'statuses' => self::STATUSES,
        ];

        return Inertia::render('Admin/Properties/Index', [
            'properties' => $properties,
            'statistics' => $statistics,
            'filters' => $request->only(['search', 'type', 'status']),
            'sort' => [
                'field' => $sortField,
                'direction' => $sortDirection,
            ],
        ]);
    }

    /**
     * Форма создания объекта
     */
    public function create(): Response
    {
        return Inertia::render('Admin/Properties/Create', [
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
            'regions' => config('regions_ru'),
            'amenitiesList' => [
                'Балкон',
                'Лифт',
                'Паркинг',
                'Охрана',
                'Детская площадка',
                'Консьерж',
                'Бассейн',
                'Сауна',
                'Wi-Fi',
                'Кондиционер',
                'Мебель',
                'Техника',
                'Гараж',
                'Система умного дома',
                'Терраса',
                'Панорамные окна',
                'Кладовая',
                'Вид на море',
            ],
        ]);
    }

    /**
     * Сохранение нового объекта
     */
    public function store(Request $request)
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
            'area' => 'required|numeric|min:0',
            'rooms' => [Rule::requiredIf(fn () => $request->input('type') !== 'Студия'), 'nullable', 'integer', 'min:0'],
            'floor' => 'required|integer|min:0',
            'total_floors' => 'required|integer|min:0',
            'type' => ['required', 'string', Rule::in(self::TYPES)],
            'status' => ['required', Rule::in(self::STATUSES)],
            'image' => 'nullable|image|max:10240',
            'images' => 'nullable|array',
            'images.*' => 'image|max:10240',
            'amenities' => 'nullable|array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'published_at' => 'nullable|date',
        ]);

        if (($validated['type'] ?? null) === 'Студия') {
            $validated['rooms'] = null;
        }
        $validated['seo_title'] = filled($validated['seo_title'] ?? null) ? trim((string) $validated['seo_title']) : null;

        // Обработка главного изображения
        if ($request->hasFile('image')) {
            $validated = array_merge($validated, $this->storeMainImage($request->file('image')));
        }

        // Обработка дополнительных изображений
        if ($request->hasFile('images')) {
            $images = [];
            foreach ($request->file('images') as $image) {
                $images[] = ImageHelper::getStorageUrl($image->store('properties', 'public'));
            }
            $validated['images'] = $images;
        }

        // Преобразование amenities в JSON
        if (isset($validated['amenities'])) {
            $validated['amenities'] = array_values($validated['amenities']);
        }

        // Установка даты публикации
        if (empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }

        Property::create($validated);

        return redirect()->route('admin.properties.index')
            ->with('success', 'Объект успешно создан!');
    }

    /**
     * Редактирование объекта
     */
    public function edit(Property $property): Response
    {
        return Inertia::render('Admin/Properties/Edit', [
            'property' => $property,
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
            'regions' => config('regions_ru'),
            'amenitiesList' => [
                'Балкон',
                'Лифт',
                'Паркинг',
                'Охрана',
                'Детская площадка',
                'Консьерж',
                'Бассейн',
                'Сауна',
                'Wi-Fi',
                'Кондиционер',
                'Мебель',
                'Техника',
                'Гараж',
                'Система умного дома',
                'Терраса',
                'Панорамные окна',
                'Кладовая',
                'Вид на море',
            ],
        ]);
    }

    /**
     * Обновление объекта
     */
    public function update(Request $request, Property $property)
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
            'area' => 'required|numeric|min:0',
            'rooms' => [Rule::requiredIf(fn () => $request->input('type') !== 'Студия'), 'nullable', 'integer', 'min:0'],
            'floor' => 'required|integer|min:0',
            'total_floors' => 'required|integer|min:0',
            'type' => ['required', 'string', Rule::in(self::TYPES)],
            'status' => ['required', Rule::in(self::STATUSES)],
            'image' => 'nullable|image|max:10240',
            'images' => 'nullable|array',
            'images.*' => 'image|max:10240',
            'amenities' => 'nullable|array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'published_at' => 'nullable|date',
        ]);

        if (($validated['type'] ?? null) === 'Студия') {
            $validated['rooms'] = null;
        }
        $validated['seo_title'] = filled($validated['seo_title'] ?? null) ? trim((string) $validated['seo_title']) : null;

        // Обработка главного изображения
        if ($request->hasFile('image')) {
            if ($property->image) {
                $oldPath = ImageHelper::storagePath($property->image);

                if ($oldPath) {
                    Storage::disk('public')->delete($oldPath);
                }

                ImageVariantHelper::delete($property->thumbnail, $property->preview);
            }

            $validated = array_merge($validated, $this->storeMainImage($request->file('image')));
        }

        // Обработка дополнительных изображений
        if ($request->hasFile('images')) {
            // Удаляем старые изображения
            if ($property->images) {
                foreach ($property->images as $oldImage) {
                    $oldPath = ImageHelper::storagePath($oldImage);

                    if ($oldPath) {
                        Storage::disk('public')->delete($oldPath);
                    }
                }
            }

            $images = [];
            foreach ($request->file('images') as $image) {
                $images[] = ImageHelper::getStorageUrl($image->store('properties', 'public'));
            }
            $validated['images'] = $images;
        }

        // Преобразование amenities в JSON
        if (isset($validated['amenities'])) {
            $validated['amenities'] = array_values($validated['amenities']);
        }

        $property->update($validated);

        return redirect()->route('admin.properties.index')
            ->with('success', 'Объект успешно обновлен!');
    }

    /**
     * Удаление объекта
     */
    public function destroy(Property $property)
    {
        // Удаляем изображения
        if ($property->image) {
            $path = ImageHelper::storagePath($property->image);

            if ($path) {
                Storage::disk('public')->delete($path);
            }

            ImageVariantHelper::delete($property->thumbnail, $property->preview);
        }

        if ($property->images) {
            foreach ($property->images as $image) {
                $path = ImageHelper::storagePath($image);

                if ($path) {
                    Storage::disk('public')->delete($path);
                }
            }
        }

        $property->delete();

        return redirect()->route('admin.properties.index')
            ->with('success', 'Объект успешно удален!');
    }

    /**
     * Публикация/Снятие с публикации
     */
    public function toggleActive(Property $property)
    {
        $property->update([
            'is_active' => ! $property->is_active,
            'published_at' => $property->is_active ? null : now(),
        ]);

        $status = $property->is_active ? 'опубликован' : 'снят с публикации';

        return back()->with('success', "Объект успешно {$status}!");
    }

    /**
     * Переключение избранного
     */
    public function toggleFeatured(Property $property)
    {
        $property->update([
            'is_featured' => ! $property->is_featured,
        ]);

        $status = $property->is_featured ? 'добавлен в избранное' : 'удален из избранного';

        return back()->with('success', "Объект успешно {$status}!");
    }

    private function storeMainImage(UploadedFile $image): array
    {
        $path = $image->store('properties', 'public');
        $variants = ImageVariantHelper::generate($path);

        return [
            'image' => ImageHelper::getStorageUrl($path),
            'thumbnail' => $variants['thumbnail']
                ? ImageHelper::getStorageUrl($variants['thumbnail'])
                : null,
            'preview' => $variants['preview']
                ? ImageHelper::getStorageUrl($variants['preview'])
                : null,
        ];
    }
}
