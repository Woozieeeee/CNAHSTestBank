<?php
/**
 * Media / FFmpeg Configuration
 *
 * Set environment variables that the app can read via getenv().
 * Consider adding this file to .gitignore if not already.
 */

// Full path to ffmpeg (fallback: if not set, code may try plain `ffmpeg` from PATH)
putenv('FFMPEG_PATH=C:\\ffmpeg\\bin\\ffmpeg.exe');

// Feature toggles
putenv('MEDIA_ENABLE_DURATION=1');      // 1 = extract duration when uploading videos
putenv('MEDIA_ENABLE_THUMBNAILS=1');    // 1 = generate thumbnail for videos

// Thumbnail options
putenv('MEDIA_THUMBNAIL_TIME=5');       // seconds from start to capture thumbnail
putenv('MEDIA_THUMBNAIL_WIDTH=480');    // width in pixels (height auto-calculated)
putenv('MEDIA_THUMBNAIL_FORMAT=jpg');   // jpg or png

// Secure streaming token secret (HMAC). Change this in production.
// Tip: set via environment or server config; this fallback is for dev only.
putenv('MEDIA_STREAM_SECRET=please-change-this-secret');

// Global toggle: allow video downloads (0 = off, 1 = on). Per-resource flag still applies when this is 0.
putenv('MEDIA_ALLOW_VIDEO_DOWNLOADS=0');

// End of media.php
