<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\PortfolioProfile;
use App\Support\PublicUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortfolioProfileController extends Controller
{
    public function edit()
    {
        return view('agency.admin.profile', ['profile' => PortfolioProfile::query()->firstOrNew()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = PortfolioProfile::query()->firstOrNew();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'title' => ['required', 'string', 'max:220'],
            'introduction' => ['required', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:160'],
            'availability' => ['nullable', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:190'],
            'philosophy' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'resume' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:8192'],
            'social_network' => ['nullable', 'array'],
            'social_network.*' => ['nullable', 'string', 'max:40'],
            'social_url' => ['nullable', 'array'],
            'social_url.*' => ['nullable', 'url', 'max:255'],
            'highlights' => ['nullable', 'string', 'max:3000'],
            'can_build' => ['nullable', 'string', 'max:3000'],
            'step_title' => ['nullable', 'array'],
            'step_body' => ['nullable', 'array'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ]);

        $links = [];
        foreach ($request->input('social_network', []) as $i => $network) {
            $url = trim((string) ($request->input('social_url')[$i] ?? ''));
            $network = trim((string) $network);
            if ($network !== '' && $url !== '') {
                $links[] = ['network' => $network, 'url' => $url];
            }
        }
        $steps = [];
        foreach ($request->input('step_title', []) as $i => $title) {
            $title = trim((string) $title);
            $body = trim((string) ($request->input('step_body')[$i] ?? ''));
            if ($title !== '' && $body !== '') {
                $steps[] = ['title' => $title, 'body' => $body];
            }
        }

        $resumePath = $profile->resume_path;
        $resumeName = $profile->resume_name;
        if ($request->hasFile('resume')) {
            $resumePath = PublicUpload::store($request->file('resume'), 'portfolio', $profile->resume_path);
            $resumeName = $request->file('resume')->getClientOriginalName();
        }

        $profile->fill([
            'name' => $data['name'],
            'title' => $data['title'],
            'introduction' => $data['introduction'],
            'location' => $data['location'] ?? null,
            'availability' => $data['availability'] ?? null,
            'email' => $data['email'] ?? null,
            'philosophy' => $data['philosophy'] ?? null,
            'photo_path' => PublicUpload::store($request->file('photo'), 'portfolio', $profile->photo_path),
            'resume_path' => $resumePath,
            'resume_name' => $resumeName,
            'social_links' => $links,
            'highlights' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $request->input('highlights'))))),
            'can_build' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $request->input('can_build'))))),
            'process_steps' => $steps,
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'is_published' => $request->boolean('is_published'),
        ])->save();
        flash()->success('Portfolio profile saved.');

        return back();
    }

    public function resume(): StreamedResponse
    {
        $profile = PortfolioProfile::current();
        abort_unless($profile->is_published && $profile->resume_path && Storage::disk('public')->exists($profile->resume_path), 404);

        return Storage::disk('public')->download($profile->resume_path, $profile->resume_name ?: 'cv.pdf');
    }
}
