<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PostRequest;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class PostController extends Controller
{
    public function index()
    {
        return view('content.posts.index', ['posts' => Post::query()->with('author:id,name')->latest('updated_at')->get()]);
    }

    public function create()
    {
        return view('content.posts.form', ['post' => new Post(['status' => Post::STATUS_DRAFT])]);
    }

    public function store(PostRequest $request): RedirectResponse
    {
        $post = Post::create($request->postAttributes() + ['author_id' => auth()->id()]);
        $this->saveCover($post, $request);
        flash()->success('Post created.');

        return redirect()->route('posts.index');
    }

    public function edit(Post $post)
    {
        return view('content.posts.form', compact('post'));
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        $post->update($request->postAttributes($post));
        $this->saveCover($post, $request);
        flash()->success('Post updated.');

        return redirect()->route('posts.index');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();
        flash()->success('Post deleted.');

        return redirect()->route('posts.index');
    }

    private function saveCover(Post $post, PostRequest $request): void
    {
        if ($request->hasFile('cover')) {
            $post->addMediaFromRequest('cover')
                ->usingFileName(Str::random(24) . '.' . strtolower($request->file('cover')->getClientOriginalExtension()))
                ->toMediaCollection('cover');
        }
    }
}
