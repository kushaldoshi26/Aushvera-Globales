<?php

namespace App\Http\Controllers;

use App\Models\SiteSection;
use App\Support\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SectionController extends Controller
{
    public function index()
    {
        $rows = SiteSection::all()->keyBy('key');
        $sections = collect(config('home_sections'))->map(fn ($d, $key) => ['key' => $key] + $d + ['row' => $rows[$key] ?? null]);

        return view('admin.sections', compact('sections'));
    }

    public function update(Request $request, string $key)
    {
        $defaults = config("home_sections.$key");
        abort_unless($defaults, 404);

        $data = $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:2000',
            'link_text' => 'nullable|string|max:60',
            'link_url' => ['nullable', 'string', 'max:2048', 'regex:#^(https?://|/(?!/))#i'],
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $row = SiteSection::firstOrNew(['key' => $key]);
        $oldImage = $row->image_url;
        $row->fill([
            'label' => $defaults['label'],
            'title' => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'link_text' => $data['link_text'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'is_visible' => $request->boolean('is_visible'),
        ]);
        if ($defaults['image'] && $request->hasFile('image_file')) {
            $row->image_url = ImageStore::put($request->file('image_file'), 1400);
        } elseif ($request->boolean('reset_image')) {
            $row->image_url = null;
        }
        $row->save();
        SiteSection::flush();
        $this->forget($oldImage, $row);

        return back()->with('success', $defaults['label'].' saved.');
    }

    public function reset(string $key)
    {
        abort_unless(config("home_sections.$key"), 404);
        $row = SiteSection::where('key', $key)->first();
        if ($row) {
            $old = $row->image_url;
            $row->delete();
            SiteSection::flush();
            $this->forget($old, null);
        }

        return back()->with('success', 'Back to the original text.');
    }

    private function forget(?string $path, ?SiteSection $keep): void
    {
        if (!$path || ($keep && $keep->image_url === $path) || !preg_match('#^/?media/(\d+)$#', $path, $m)) {
            return;
        }
        $refs = ["media/{$m[1]}", "/media/{$m[1]}"];
        if (!DB::table('banners')->whereIn('image_url', $refs)->orWhereIn('mobile_image_url', $refs)->exists()
            && !DB::table('products')->whereIn('image', $refs)->exists()
            && !DB::table('site_sections')->whereIn('image_url', $refs)->exists()) {
            DB::table('media')->where('id', (int) $m[1])->delete();
        }
    }
}
