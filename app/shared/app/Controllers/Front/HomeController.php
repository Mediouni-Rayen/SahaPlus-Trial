<?php
declare(strict_types=1);

final class HomeController extends Controller
{
    public function index(): void
    {
        $title = 'Welcome';
        $currentPage = 'home';
        $modules = Module::all();
        $stylesheets = ['shared/assets/css/home.css'];
        $scripts = ['shared/assets/js/tour.js'];
        $chapters = require __DIR__ . '/../../../config/tour.php';
        $this->viewData = compact('title', 'currentPage', 'modules', 'stylesheets', 'scripts', 'chapters');
        $this->renderFront('home');
    }

    /**
     * The guided tour video, sent in pieces of 1 MB at most (HTTP "Range" requests).
     * PHP's built-in server cannot do this by itself, and without it the visitor cannot jump to a chapter.
     */
    public function tourVideo(): void
    {
        $file = __DIR__ . '/../../../assets/video/saha-tour.mp4';
        if (!is_file($file)) {
            http_response_code(404);
            return;
        }
        $size = (int)filesize($file);
        $start = 0;
        $end = $size - 1;
        if (preg_match('/^bytes=(\d*)-(\d*)$/', (string)($_SERVER['HTTP_RANGE'] ?? ''), $range) && $range[1] . $range[2] !== '') {
            if ($range[1] === '') {                                  // "bytes=-500": the last 500 bytes
                $start = max(0, $size - (int)$range[2]);
            } else {
                $start = (int)$range[1];
                $end = $range[2] === '' ? $end : min($end, (int)$range[2]);
            }
            if ($start > $end) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                return;
            }
            $end = min($end, $start + 1048575);
            http_response_code(206);
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
        }
        header('Content-Type: video/mp4');
        header('Accept-Ranges: bytes');
        header('Content-Length: ' . ($end - $start + 1));
        header('Cache-Control: public, max-age=3600');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
            return;
        }
        $handle = fopen($file, 'rb');
        fseek($handle, $start);
        for ($left = $end - $start + 1; $left > 0 && !feof($handle) && !connection_aborted(); $left -= 65536) {
            echo fread($handle, min(65536, $left));
        }
        fclose($handle);
    }

    /** Menu links point here; the real pages live in each feature folder. */
    public function comingSoon(): void
    {
        $key = (string)(filter_input(INPUT_GET, 'module', FILTER_UNSAFE_RAW) ?: 'home');
        $module = Module::find($key);
        if ($module === null) {
            $this->index();
            return;
        }
        $title = $module->name;
        $currentPage = $module->key;
        $this->viewData = compact('title', 'currentPage', 'module');
        $this->renderFront('coming_soon');
    }
}
