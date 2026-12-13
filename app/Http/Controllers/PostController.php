<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostController extends Controller
{
    public function index()
    {
        $posts = Post::orderByDesc('event_date')->orderByDesc('id')->get();

        return view('admin.posts', compact('posts'));
    }

    private function rules(): array
    {
        return [
            'type' => 'required|in:event,blog',
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:500',
            'body' => 'nullable|string|max:5000',
            'event_date' => 'nullable|date',
            'location' => 'nullable|string|max:255',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'remove_image' => 'sometimes|boolean',
            'is_published' => 'sometimes|boolean',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['is_published'] = $request->boolean('is_published', true);
        if ($request->hasFile('image_file')) {
            $data['image_url'] = ImageStore::put($request->file('image_file'), 1200);
        }
        unset($data['image_file'], $data['remove_image']);
        Post::create($data);

        return back()->with('success', ucfirst($data['type']).' added.');
    }

    public function update(Request $request, Post $post)
    {
        $data = $request->validate($this->rules());
        $oldImage = $post->image_url;
        $data['is_published'] = $request->boolean('is_published');
        if ($request->hasFile('image_file')) {
            $data['image_url'] = ImageStore::put($request->file('image_file'), 1200);
        } elseif ($request->boolean('remove_image')) {
            $data['image_url'] = null;
        }
        unset($data['image_file'], $data['remove_image']);
        $post->update($data);
        if ($oldImage && $oldImage !== $post->image_url) {
            $this->forgetImage($oldImage);
        }

        return back()->with('success', ucfirst($data['type']).' updated.');
    }

    public function toggle(Post $post)
    {
        $post->update(['is_published' => !$post->is_published]);

        return back()->with('success', $post->is_published ? 'Published on About page.' : 'Hidden from About page.');
    }

    public function destroy(Post $post)
    {
        $img = $post->image_url;
        $post->delete();
        $this->forgetImage($img);

        return back()->with('success', 'Entry deleted.');
    }

    private function forgetImage(?string $path): void
    {
        if (!$path || !preg_match('#^/?media/(\d+)$#', $path, $m)) {
            return;
        }
        $refs = ["media/{$m[1]}", "/media/{$m[1]}"];
        $inUse = DB::table('posts')->whereIn('image_url', $refs)->exists()
            || DB::table('banners')->whereIn('image_url', $refs)->orWhereIn('mobile_image_url', $refs)->exists()
            || DB::table('site_sections')->whereIn('image_url', $refs)->exists()
            || DB::table('products')->whereIn('image', $refs)->exists();
        if (!$inUse) {
            DB::table('media')->where('id', (int) $m[1])->delete();
        }
    }
}
