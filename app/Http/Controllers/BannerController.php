<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Support\ImageStore;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BannerController extends Controller
{
    /** Public: only banners that are active and inside their date range. */
    public function publicIndex()
    {
        $banners = Banner::live()->get()->map(fn (Banner $b) => [
            'id' => $b->id,
            'title' => $b->title,
            'image_url' => $b->image_src,
            'link_url' => $b->safe_link,
            'mobile_image_url' => $b->mobile_image_src,
            'subtitle' => $b->subtitle,
            'description' => $b->description,
            'button_text' => $b->button_text,
            'rotation_time' => $b->rotation_time ?: 5,
        ]);

        return response()->json(['success' => true, 'data' => $banners]);
    }

    /** Admin: every banner, whatever its state. */
    public function index()
    {
        return response()->json(['success' => true, 'data' => Banner::orderBy('display_order')->orderBy('id')->get()]);
    }

    private function rules(bool $creating): array
    {
        return [
            'title' => 'required|string|max:255',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'mobile_image_file' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'remove_mobile_image' => 'sometimes|boolean',
            'subtitle' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'button_text' => 'nullable|string|max:60',
            'image_url' => [($creating ? 'required_without:image_file' : 'nullable'), 'nullable', 'string', 'max:2048', 'regex:#^(https?://|/?media/\d+$|/?assets/)#i'],
            'link_url' => ['nullable', 'string', 'max:2048', 'regex:#^(https?://|/(?!/))#i'],
            'display_order' => 'nullable|integer|min:0|max:10000',
            'rotation_time' => 'nullable|integer|min:2|max:60',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'sometimes|boolean',
        ];
    }

    private function when(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value)->setTimezone(config('app.timezone')) : null;
    }

    private function attributes(Request $request, array $data, ?Banner $existing = null): array
    {
        $image = $existing?->image_url;
        if ($request->hasFile('image_file')) {
            $image = ImageStore::put($request->file('image_file'), 1920);
        } elseif (!empty($data['image_url'])) {
            $image = $data['image_url'];
        }

        $mobile = $existing?->mobile_image_url;
        if ($request->hasFile('mobile_image_file')) {
            $mobile = ImageStore::put($request->file('mobile_image_file'), 1200);
        } elseif ($request->boolean('remove_mobile_image')) {
            $mobile = null;
        }

        return [
            'mobile_image_url' => $mobile,
            'subtitle' => $data['subtitle'] ?? null,
            'description' => $data['description'] ?? null,
            'button_text' => $data['button_text'] ?? null,
            'title' => $data['title'],
            'image_url' => $image,
            'link_url' => $data['link_url'] ?? null,
            'display_order' => $data['display_order'] ?? 0,
            'rotation_time' => $data['rotation_time'] ?? 5,
            'start_date' => $this->when($data['start_date'] ?? null),
            'end_date' => $this->when($data['end_date'] ?? null),
            'is_active' => $data['is_active'] ?? true,
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));
        $banner = Banner::create($this->attributes($request, $data));

        return response()->json(['success' => true, 'id' => $banner->id, 'data' => $banner], 201);
    }

    public function update(Request $request, $id)
    {
        $banner = Banner::findOrFail($id);
        $data = $request->validate($this->rules(false));
        $before = $banner->only($this->versioned());

        $banner->update($this->attributes($request, $data, $banner));
        $this->snapshot($banner, $before);
        $this->pruneVersions($banner);

        return response()->json(['success' => true, 'data' => $banner]);
    }

    private function versioned(): array
    {
        return ['title', 'image_url', 'mobile_image_url', 'subtitle', 'description', 'button_text', 'link_url',
            'display_order', 'rotation_time', 'start_date', 'end_date', 'is_active'];
    }

    private function snapshot(Banner $banner, array $before): void
    {
        DB::table('banner_versions')->insert([
            'banner_id' => $banner->id,
            'snapshot' => json_encode($before),
            'changed_by' => auth()->id(),
            'created_at' => now(),
        ]);
    }

    /** Keep the last 10 versions; images only they still point to are removed with them. */
    private function pruneVersions(Banner $banner): void
    {
        $old = DB::table('banner_versions')->where('banner_id', $banner->id)->orderByDesc('id')->skip(10)->take(1000)->get();
        foreach ($old as $row) {
            DB::table('banner_versions')->where('id', $row->id)->delete();
            $snap = json_decode($row->snapshot, true) ?: [];
            foreach ([$snap['image_url'] ?? null, $snap['mobile_image_url'] ?? null] as $img) {
                $this->forgetImage($img);
            }
        }
    }

    public function versions($id)
    {
        Banner::findOrFail($id);
        $rows = DB::table('banner_versions')->where('banner_id', $id)->orderByDesc('id')->limit(10)->get()->map(function ($r) {
            $snap = json_decode($r->snapshot, true) ?: [];
            $img = $snap['image_url'] ?? '';

            return [
                'id' => $r->id,
                'saved_at' => $r->created_at,
                'title' => $snap['title'] ?? '',
                'subtitle' => $snap['subtitle'] ?? '',
                'is_active' => (bool) ($snap['is_active'] ?? false),
                'image_src' => preg_match('#^https?://#i', $img) ? $img : asset(ltrim($img, '/')),
            ];
        });

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function restore($id, $version)
    {
        $banner = Banner::findOrFail($id);
        $row = DB::table('banner_versions')->where('banner_id', $banner->id)->where('id', $version)->firstOrFail();
        $snap = array_intersect_key(json_decode($row->snapshot, true) ?: [], array_flip($this->versioned()));

        $before = $banner->only($this->versioned());
        $banner->update($snap);
        $this->snapshot($banner, $before); // restoring is itself undoable
        $this->pruneVersions($banner);

        return response()->json(['success' => true, 'data' => $banner->fresh()]);
    }

    public function destroy($id)
    {
        $banner = Banner::findOrFail($id);
        $images = [$banner->image_url, $banner->mobile_image_url];
        $versions = DB::table('banner_versions')->where('banner_id', $banner->id)->pluck('snapshot');
        $banner->delete();
        DB::table('banner_versions')->where('banner_id', $banner->id)->delete();
        foreach ($versions as $v) {
            $snap = json_decode($v, true) ?: [];
            array_push($images, $snap['image_url'] ?? null, $snap['mobile_image_url'] ?? null);
        }
        foreach (array_unique(array_filter($images)) as $img) {
            $this->forgetImage($img);
        }

        return response()->json(['success' => true]);
    }

    public function toggle($id)
    {
        $banner = Banner::findOrFail($id);
        $banner->update(['is_active' => !$banner->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Banner status updated',
            'is_active' => $banner->is_active,
        ]);
    }

    /** Stand-alone image upload (kept for API users); the image is stored in the database. */
    public function upload(Request $request)
    {
        $request->validate(['image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120']);
        $path = ImageStore::put($request->file('image'), 1920);

        return response()->json(['success' => true, 'filename' => $path, 'path' => $path]);
    }

    public function delete(Request $request)
    {
        $path = (string) $request->input('filename');

        return $this->forgetImage($path)
            ? response()->json(['success' => true])
            : response()->json(['success' => false], 404);
    }

    private function versionUses(array $refs): bool
    {
        foreach (DB::table('banner_versions')->pluck('snapshot') as $json) {
            $snap = json_decode($json, true) ?: [];
            if (in_array($snap['image_url'] ?? null, $refs, true) || in_array($snap['mobile_image_url'] ?? null, $refs, true)) {
                return true;
            }
        }

        return false;
    }

    /** Remove a database-stored image once nothing references it any more. */
    private function forgetImage(?string $path): bool
    {
        if (!$path || !preg_match('#^/?media/(\d+)$#', $path, $m)) {
            return false;
        }

        $id = (int) $m[1];
        $refs = ["media/$id", "/media/$id"];
        $inUse = DB::table('banners')->where(fn ($q) => $q->whereIn('image_url', $refs)->orWhereIn('mobile_image_url', $refs))->exists()
            || $this->versionUses($refs)
            || DB::table('site_sections')->whereIn('image_url', $refs)->exists()
            || DB::table('products')->whereIn('image', ["media/$id", "/media/$id"])->exists();

        return !$inUse && DB::table('media')->where('id', $id)->delete() > 0;
    }
}
