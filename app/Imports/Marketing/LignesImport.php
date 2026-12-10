<?php

namespace App\Imports\Marketing;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithLimit;
use Maatwebsite\Excel\Concerns\WithStartRow;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * Lecture brute d'un bloc de lignes d'un fichier CSV / XLSX (maatwebsite/excel).
 * Toutes les valeurs sont lues comme du texte : un téléphone « 0707070707 » garde son 0.
 */
class LignesImport extends StringValueBinder implements ToArray, WithStartRow, WithLimit, WithCustomCsvSettings, WithCustomValueBinder
{
    public function __construct(
        private int $debut,
        private int $nombre,
        private array $csv = [],
    ) {
    }

    public function array(array $array): void
    {
        // Lecture seule via Excel::toArray().
    }

    public function startRow(): int
    {
        return $this->debut;
    }

    public function limit(): int
    {
        return $this->nombre;
    }

    public function getCsvSettings(): array
    {
        return array_merge(['delimiter' => ',', 'input_encoding' => 'UTF-8'], $this->csv);
    }
}
