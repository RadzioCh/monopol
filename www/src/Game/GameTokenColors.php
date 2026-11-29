<?php

namespace App\Game;

final class GameTokenColors
{
    /** @var list<array{name: string, hex: string}> */
    public const ALL = [
        ['name' => 'Koralowy', 'hex' => '#FF6B6B'],
        ['name' => 'Pomarańczowy', 'hex' => '#FF922B'],
        ['name' => 'Bursztynowy', 'hex' => '#FCC419'],
        ['name' => 'Limonkowy', 'hex' => '#A9E34B'],
        ['name' => 'Jasnozielony', 'hex' => '#69DB7C'],
        ['name' => 'Miętowy', 'hex' => '#38D9A9'],
        ['name' => 'Turkusowy', 'hex' => '#3BC9DB'],
        ['name' => 'Błękitny', 'hex' => '#4DABF7'],
        ['name' => 'Niebieski', 'hex' => '#339AF0'],
        ['name' => 'Lawendowy', 'hex' => '#9775FA'],
        ['name' => 'Fioletowy', 'hex' => '#DA77F2'],
        ['name' => 'Różowy', 'hex' => '#F783AC'],
        ['name' => 'Łososiowy', 'hex' => '#FF8787'],
        ['name' => 'Złoty', 'hex' => '#E9C46A'],
        ['name' => 'Jasny szmaragd', 'hex' => '#20C997'],
        ['name' => 'Jasny błękit', 'hex' => '#74C0FC'],
        ['name' => 'Jasny fiolet', 'hex' => '#B197FC'],
        ['name' => 'Malinowy', 'hex' => '#F06595'],
        ['name' => 'Jasna limonka', 'hex' => '#C0EB75'],
        ['name' => 'Jasny turkus', 'hex' => '#66D9E8'],
    ];

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::ALL, 'hex');
    }
}
