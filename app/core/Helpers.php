<?php
declare(strict_types=1);

final class Helpers
{
    private static ?array $appConfig = null;
    private static ?array $restaurantConfig = null;

    public static function appConfig(?string $key = null, mixed $default = null): mixed
    {
        if (self::$appConfig === null) {
            self::$appConfig = require APP_PATH . '/config/app.php';
        }
        if ($key === null) {
            return self::$appConfig;
        }
        return self::$appConfig[$key] ?? $default;
    }

    public static function restaurantConfig(?string $key = null, mixed $default = null): mixed
    {
        if (self::$restaurantConfig === null) {
            self::$restaurantConfig = require APP_PATH . '/config/restaurant.php';
        }
        if ($key === null) {
            return self::$restaurantConfig;
        }
        return self::$restaurantConfig[$key] ?? $default;
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function url(string $path = ''): string
    {
        $base = (string) self::appConfig('base_url', '');
        $clean = '/' . ltrim($path, '/');
        if ($clean === '/') {
            return $base !== '' ? $base . '/' : '/';
        }
        return $base . $clean;
    }

    public static function asset(string $path): string
    {
        $base = (string) self::appConfig('asset_url', '');
        $clean = ltrim($path, '/');
        $fullPath = PUBLIC_PATH . '/' . $clean;
        $version = is_file($fullPath) ? '?v=' . filemtime($fullPath) : '';
        return $base . '/' . $clean . $version;
    }

    public static function formatRupiah(int|float $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    public static function formatNumber(int|float|string|null $num): string
    {
        if ($num === null || $num === '') {
            return '-';
        }
        $f = (float) $num;
        return fmod($f, 1.0) === 0.0 ? (string) (int) $f : rtrim(rtrim(number_format($f, 2, '.', ''), '0'), '.');
    }

    public static function nowJakarta(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone((string) self::appConfig('timezone', 'Asia/Jakarta')));
    }

    public static function todayJakarta(): string
    {
        return self::nowJakarta()->format('Y-m-d');
    }

    public static function isAjaxRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        return str_contains($accept, 'application/json')
            || strtolower($xhr) === 'xmlhttprequest'
            || str_contains($uri, '/api/');
    }

    public static function json(array $payload, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path));
        exit;
    }

    public static function readJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function getRestaurantStatus(?DateTimeImmutable $now = null): array
    {
        $cfg = self::restaurantConfig();
        $now = $now ?? self::nowJakarta();
        $dayNum = (int) $now->format('N');
        $schedule = $cfg['operating_hours'][$dayNum] ?? null;

        if (!empty($cfg['special_closed'])) {
            return [
                'is_open' => false,
                'label' => 'Restoran Sedang Tutup',
                'detail' => $cfg['special_closed_reason'] !== '' ? $cfg['special_closed_reason'] : 'Tutup sementara sesuai jadwal khusus.',
                'today_hours' => $schedule && $schedule['open'] && $schedule['close']
                    ? $schedule['open'] . ' – ' . $schedule['close'] . ' WIB'
                    : 'Tutup',
            ];
        }

        if (!$schedule || empty($schedule['open']) || empty($schedule['close'])) {
            return [
                'is_open' => false,
                'label' => 'Restoran Sedang Tutup',
                'detail' => 'Hari ini libur operasional.',
                'today_hours' => 'Tutup',
            ];
        }

        $todayStr = $now->format('Y-m-d');
        $tz = $now->getTimezone();
        $openAt = DateTimeImmutable::createFromFormat('Y-m-d H:i', $todayStr . ' ' . $schedule['open'], $tz);
        $closeAt = DateTimeImmutable::createFromFormat('Y-m-d H:i', $todayStr . ' ' . $schedule['close'], $tz);
        if ($openAt !== false && $closeAt !== false && $closeAt <= $openAt) {
            $closeAt = $closeAt->modify('+1 day');
        }

        $isOpen = $openAt !== false && $closeAt !== false && $now >= $openAt && $now < $closeAt;

        return [
            'is_open' => $isOpen,
            'label' => $isOpen ? 'Buka Sekarang' : 'Restoran Sedang Tutup',
            'detail' => $schedule['label'] . ', ' . $schedule['open'] . ' – ' . $schedule['close'] . ' WIB',
            'today_hours' => $schedule['open'] . ' – ' . $schedule['close'] . ' WIB',
        ];
    }

    public static function buildNutritionDisplay(array $product): array
    {
        $isBeverage = !empty($product['is_beverage']);
        $items = [];

        if ($product['protein_g'] !== null && $product['protein_g'] !== '') {
            $items[] = [
                'type' => 'protein',
                'text' => self::formatNumber($product['protein_g']) . ' g Protein',
            ];
        }
        if ($product['calories_kcal'] !== null && $product['calories_kcal'] !== '') {
            $items[] = [
                'type' => 'calories',
                'text' => (int) $product['calories_kcal'] . ' kcal',
            ];
        }
        if ($isBeverage && $product['added_sugar_g'] !== null && $product['added_sugar_g'] !== '') {
            $items[] = [
                'type' => 'added_sugar',
                'text' => self::formatNumber($product['added_sugar_g']) . ' g Added Sugar',
            ];
        }

        return $items;
    }

    public static function flash(string $key, ?string $message = null): ?string
    {
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return null;
        }
        if (!isset($_SESSION['_flash'][$key])) {
            return null;
        }
        $val = (string) $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $val;
    }

    public static function slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        return trim($slug, '-') ?: 'item-' . time();
    }

    public static function formatCardNutrition(array $product): string
    {
        $parts = [];
        if ($product['protein_g'] !== null && $product['protein_g'] !== '') {
            $parts[] = self::formatNumber($product['protein_g']) . ' g protein';
        }
        if ($product['calories_kcal'] !== null && $product['calories_kcal'] !== '') {
            $parts[] = (int) $product['calories_kcal'] . ' kcal';
        }
        if (!empty($product['is_beverage']) && $product['added_sugar_g'] !== null && $product['added_sugar_g'] !== '') {
            $parts[] = self::formatNumber($product['added_sugar_g']) . ' g added sugar';
        }
        return implode(' · ', $parts);
    }

    public static function logoFilterSvg(): string
    {
        return '<svg width="0" height="0" style="position:absolute;width:0;height:0;overflow:hidden;pointer-events:none;" aria-hidden="true">'
            . '<defs><filter id="pbLogoOnLight" color-interpolation-filters="sRGB">'
            . '<feColorMatrix type="matrix" values="1.00 -0.89 0 0 0  0.095 0.011 0 0 0  0.095 0.007 0 0 0  0 0 0 1 0"/>'
            . '</filter></defs></svg>';
    }

    public static function logoHtml(bool $onDark = false): string
    {
        $cls = $onDark ? 'logo-img logo-on-dark' : 'logo-img logo-on-light';
        $src = self::e(self::asset('assets/images/probite-logo.png'));
        return '<span class="logo"><img src="' . $src . '" alt="Probite Corner — Your Daily Protein Habit" class="' . $cls . '"></span>';
    }

    public static function icon(string $name, int $size = 20, float $strokeWidth = 1.8): string
    {
        $paths = [
            'arrow'     => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
            'bag'       => '<path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/>',
            'cart'      => '<circle cx="9" cy="20" r="1.6" fill="currentColor" stroke="none"/><circle cx="17.5" cy="20" r="1.6" fill="currentColor" stroke="none"/><path d="M2.5 3.8h2.7l2.1 10.6a1.5 1.5 0 0 0 1.47 1.2h8.73a1.5 1.5 0 0 0 1.45-1.13L20.8 7H5.9"/>',
            'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
            'plus'      => '<path d="M12 5v14M5 12h14"/>',
            'minus'     => '<path d="M5 12h14"/>',
            'close'     => '<path d="m6 6 12 12M18 6 6 18"/>',
            'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'pin'       => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2"/>',
            'phone'     => '<path d="M7 3 4 5c0 8 7 15 15 15l2-3-5-3-2 2c-3-1-5-3-6-6l2-2-3-5Z"/>',
            'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>',
            'tiktok'    => '<path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/>',
            'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'chart'     => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
            'orders'    => '<path d="M7 3h10l2 4v14H5V7l2-4Z"/><path d="M5 8h14M9 12h6M9 16h4"/>',
            'queue'     => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/>',
            'box'       => '<path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/>',
            'check'     => '<path d="m5 12 4 4L19 6"/>',
            'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
            'trash'     => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/>',
        ];
        $inner = $paths[$name] ?? '';
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $strokeWidth . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
    }
}
