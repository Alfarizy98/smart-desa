<?php

namespace App\Support;

use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

/**
 * Teks yang diawali "=" (mis. judul pengaduan dari form publik) ditulis sebagai
 * teks biasa, bukan rumus. Berlaku untuk semua ekspor lewat config/excel.php.
 */
class NilaiExcelAman extends DefaultValueBinder
{
    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value) && str_starts_with($value, '=')) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            // Tetap teks walau selnya dibuka lalu disimpan ulang di Excel
            $cell->getStyle()->setQuotePrefix(true);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
