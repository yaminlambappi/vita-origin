# Sample work

Put approved clips and matching JPG posters in this directory. Encode MP4 with H.264, under 15 MB per clip. Use up to 1280 × 720 for landscape or 720 × 1280 for portrait. Match the poster to the video aspect ratio. Include WebVTT captions when the audio conveys information.

Add a record to [the gallery config](../../config/demos.php) using filenames relative to this directory. The following entry illustrates the format.

```php
[
    'title' => 'Launch preview',
    'description' => 'A product introduction in three shots.',
    'duration' => '15s',
    'category' => 'Promo video',
    'orientation' => 'landscape',
    'offer' => 'ai-video-trailers',
    'video' => 'launch-preview.mp4',
    'poster' => 'launch-preview.jpg',
    'captions' => 'launch-preview.en.vtt',
],
```

Choose Promo video, Chatbot or Web. Set orientation to landscape or portrait. Set the optional offer slug to restrict the preview to one offer page. Omit captions for a silent clip. A record appears only when its media files exist. An empty catalogue hides the navigation item and homepage gallery.

Staff can also publish an offer’s MP4 from **Studio → Offers**. Upload the clip, describe it, select its poster artwork, enter its duration and orientation, and enable **List the uploaded MP4 as sample work**. Draft offers stay private. Clearing that checkbox removes the gallery entry while keeping the cover on the offer.
