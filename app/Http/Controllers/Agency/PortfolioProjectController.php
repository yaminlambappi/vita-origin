<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\PortfolioProject;
use App\Support\PublicUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class PortfolioProjectController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(PortfolioProject::query())
                ->addColumn('project', fn (PortfolioProject $project) => '<a href="' . route('portfolio-projects.edit', $project) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($project->title) . '</a>' . ($project->is_private ? ' <span class="badge badge-light">Private</span>' : ''))
                ->addColumn('status', fn (PortfolioProject $project) => $project->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-secondary">Draft</span>')
                ->addColumn('action', fn (PortfolioProject $project) => '<a href="' . route('portfolio-projects.edit', $project) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>')
                ->filterColumn('project', fn ($query, $keyword) => $query->where('title', 'like', "%{$keyword}%"))
                ->orderColumn('project', 'title $1')
                ->rawColumns(['project', 'status', 'action'])
                ->make(true);
        }

        return view('agency.admin.projects.index');
    }

    public function create()
    {
        return view('agency.admin.projects.form', ['project' => new PortfolioProject(['stack' => [], 'features' => [], 'gallery' => [], 'is_published' => false])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = PortfolioProject::create($this->data($request) + [
            'cover_path' => PublicUpload::store($request->file('cover'), 'projects'),
            'gallery' => $this->gallery($request, []),
        ]);
        flash()->success('Project created.');

        return redirect()->route('portfolio-projects.edit', $project);
    }

    public function edit(PortfolioProject $portfolio_project)
    {
        return view('agency.admin.projects.form', ['project' => $portfolio_project]);
    }

    public function update(Request $request, PortfolioProject $portfolio_project): RedirectResponse
    {
        $portfolio_project->update($this->data($request, $portfolio_project) + [
            'cover_path' => PublicUpload::store($request->file('cover'), 'projects', $portfolio_project->cover_path),
            'gallery' => $this->gallery($request, $portfolio_project->gallery ?? []),
        ]);
        flash()->success('Project updated.');

        return back();
    }

    public function destroy(PortfolioProject $portfolio_project): RedirectResponse
    {
        foreach (array_filter([$portfolio_project->cover_path, ...($portfolio_project->gallery ?? [])]) as $path) {
            Storage::disk('public')->delete($path);
        }
        $portfolio_project->delete();
        flash()->success('Project deleted.');

        return redirect()->route('portfolio-projects.index');
    }

    private function data(Request $request, ?PortfolioProject $project = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('portfolio_projects', 'slug')->ignore($project)],
            'summary' => ['required', 'string', 'max:400'],
            'problem' => ['nullable', 'string', 'max:8000'],
            'solution' => ['nullable', 'string', 'max:8000'],
            'implementation' => ['nullable', 'string', 'max:8000'],
            'stack' => ['nullable', 'string', 'max:500'],
            'features' => ['nullable', 'string', 'max:4000'],
            'live_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'cover' => ['nullable', 'image', 'max:4096'],
            'gallery.*' => ['nullable', 'image', 'max:4096'],
        ]);
        $slug = $data['slug'] ?: Str::slug($data['title']);
        $base = $slug ?: 'project';
        $slug = $base;
        $i = 2;
        while (PortfolioProject::where('slug', $slug)->when($project, fn ($q) => $q->whereKeyNot($project->id))->exists()) {
            $slug = $base . '-' . $i++;
        }

        return [
            'title' => $data['title'],
            'slug' => $slug,
            'summary' => $data['summary'],
            'problem' => $data['problem'] ?? null,
            'solution' => $data['solution'] ?? null,
            'implementation' => $data['implementation'] ?? null,
            'stack' => array_values(array_filter(array_map('trim', explode(',', (string) ($data['stack'] ?? ''))))),
            'features' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($data['features'] ?? ''))))),
            'live_url' => $data['live_url'] ?? null,
            'github_url' => $data['github_url'] ?? null,
            'is_private' => $request->boolean('is_private'),
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
        ];
    }

    private function gallery(Request $request, array $existing): array
    {
        $keep = array_values(array_intersect($existing, (array) $request->input('keep_gallery', $existing)));
        foreach (array_diff($existing, $keep) as $path) {
            Storage::disk('public')->delete($path);
        }
        foreach ($request->file('gallery', []) as $file) {
            if ($file) {
                $keep[] = PublicUpload::store($file, 'projects');
            }
        }

        return array_values(array_filter($keep));
    }
}
