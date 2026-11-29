<?php

namespace App\Svg;

final class GameBoard
{
    /** @return array<string, string> */
    public function icons(): array
    {
        return [
            'start' => $this->icon('<path d="M4 12h14m-5-5 5 5-5 5"/><path d="M4 5v14"/>'),
            'railway' => $this->icon('<rect x="5" y="3" width="14" height="15" rx="3"/><path d="M8 7h8M8 12h8M8 18l-2 3m10-3 2 3"/><circle cx="9" cy="15" r=".7"/><circle cx="15" cy="15" r=".7"/>'),
            'jail' => $this->icon('<rect x="5" y="4" width="14" height="16" rx="1"/><path d="M9 4v16m6-16v16M5 10h14"/>'),
            'parking' => $this->icon('<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 17V7h4a3 3 0 0 1 0 6H9"/>'),
            'go_to_jail' => $this->icon('<path d="M3 7h7l3 4-3 4H3"/><rect x="14" y="5" width="7" height="14" rx="1"/><path d="M17.5 5v14"/>'),
            'power_plant' => $this->icon('<path d="m13 2-8 11h6l-1 9 9-12h-6z"/>'),
            'waterworks' => $this->icon('<path d="M12 2c-2 4-7 9-7 13a7 7 0 0 0 14 0c0-4-5-9-7-13z"/>'),
            'community_chest' => $this->icon('<rect x="4" y="6" width="16" height="14" rx="2"/><path d="M8 6V4h8v2M4 11h16M10 15h4"/>'),
            'tax' => $this->icon('<circle cx="7" cy="7" r="2"/><circle cx="17" cy="17" r="2"/><path d="M5 19 19 5"/>'),
            'chance' => $this->icon('<path d="M9 8a3 3 0 0 1 6 0c0 2-3 2-3 5M12 18h.01"/>'),
        ];
    }

    public function numberWheel(): string
    {
        $center = 120;
        $radius = 112;
        $segmentAngle = 360 / 13;
        $svg = '<svg class="number-wheel" viewBox="0 0 240 240" role="img" aria-label="Koło losujące liczby od 0 do 12">';
        $svg .= '<g class="number-wheel-rotor" data-wheel-rotor><g class="number-wheel-sectors" data-wheel-sectors>';

        for ($number = 0; $number < 13; ++$number) {
            $startAngle = -90 + $number * $segmentAngle;
            $endAngle = $startAngle + $segmentAngle;
            $start = $this->wheelPoint($center, $radius, $startAngle);
            $end = $this->wheelPoint($center, $radius, $endAngle);
            $gray = 76 + ($number * 6);
            $fill = sprintf('#%02x%02x%02x', $gray, $gray, $gray);

            $svg .= sprintf(
                '<path class="wheel-sector" data-wheel-value="%d" d="M %d %d L %.3f %.3f A %d %d 0 0 1 %.3f %.3f Z" fill="%s"/>',
                $number,
                $center,
                $center,
                $start[0],
                $start[1],
                $radius,
                $radius,
                $end[0],
                $end[1],
                $fill,
            );
        }

        $svg .= '</g><g class="number-wheel-labels" aria-hidden="true">';
        for ($number = 0; $number < 13; ++$number) {
            $angle = -90 + ($number + 0.5) * $segmentAngle;
            $point = $this->wheelPoint($center, 83, $angle);
            $labelRotation = $angle + 90;
            // if ($angle > 0 && $angle < 180) {
            //     //$labelRotation -= 180;
            // }
            $svg .= sprintf(
                '<text x="%.3f" y="%.3f" transform="rotate(%.3f %.3f %.3f)">%d</text>',
                $point[0],
                $point[1] + 5,
                $labelRotation,
                $point[0],
                $point[1],
                $number,
            );
        }

        $svg .= '</g><circle class="number-wheel-border" cx="120" cy="120" r="112"/></g></svg>';

        return $svg;
    }

    /** @return array{float, float} */
    private function wheelPoint(int $center, int $radius, float $angle): array
    {
        $radians = deg2rad($angle);

        return [
            $center + $radius * cos($radians),
            $center + $radius * sin($radians),
        ];
    }

    private function icon(string $paths): string
    {
        return '<svg class="tile-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>';
    }
}
