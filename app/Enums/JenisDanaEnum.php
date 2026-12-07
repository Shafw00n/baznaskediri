<?php

namespace App\Enums;

enum JenisDanaEnum: string
{
    case ZAKAT_MAAL = 'zakat_maal';
    case ZAKAT_FITRAH = 'zakat_fitrah';
    case IST = 'ist';
    case ISTT = 'istt';
    case DSKL = 'dskl';
    case FIDYAH = 'fidyah';
    case TITIPAN = 'titipan';
    case ZAKAT = 'zakat';
    case INFAQ = 'infaq';
    case SEDEKAH = 'sedekah';

    public function label(): string
    {
        return match ($this) {
            self::ZAKAT_MAAL => 'Zakat Maal',
            self::ZAKAT_FITRAH => 'Zakat Fitrah',
            self::IST => 'Infaq Sedekah Terikat (IST)',
            self::ISTT => 'Infaq Sedekah Tidak Terikat (ISTT)',
            self::DSKL => 'DSKL (Dana Sosial Keagamaan Lainnya)',
            self::FIDYAH => 'Fidyah',
            self::TITIPAN => 'Titipan',
            self::ZAKAT => 'Zakat',
            self::INFAQ => 'Infaq',
            self::SEDEKAH => 'Sedekah',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }
}