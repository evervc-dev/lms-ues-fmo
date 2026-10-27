<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descargas de las pantallas que exportan (ADR-049): CSV, Excel y PDF con la misma forma de llamarse.
 *
 * Los tres reciben las columnas y las filas ya resueltas por el Service de cada módulo: aquí no hay consultas
 * ni permisos. Quien exporta ya pasó por el alcance al armar los datos.
 *
 *     return Exportacion::xlsx('notas-PRN115.xlsx', $columnas, $filas, titulo: 'Notas · PRN115 · 01');
 *     return Exportacion::pdf('notas-PRN115.pdf', 'exportaciones.notas', ['libro' => $libro]);
 */
final class Exportacion
{
    /**
     * CSV con BOM: Excel lo abre con los acentos bien y sin el asistente de importación de texto.
     *
     * @param  array<int, string>  $columnas
     * @param  iterable<int, array<int, string|int|float|null>>  $filas
     */
    public static function csv(string $nombre, array $columnas, iterable $filas): StreamedResponse
    {
        return response()->streamDownload(function () use ($columnas, $filas): void {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $columnas);
            foreach ($filas as $fila) {
                fputcsv($salida, $fila);
            }
            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Libro de Excel de una hoja, escrito en streaming: openspout no arma el archivo entero en memoria, así
     * que un acta de mil filas pesa lo mismo que una de diez.
     *
     * @param  array<int, string>  $columnas
     * @param  iterable<int, array<int, string|int|float|null>>  $filas
     */
    public static function xlsx(string $nombre, array $columnas, iterable $filas, ?string $titulo = null): StreamedResponse
    {
        return response()->streamDownload(function () use ($columnas, $filas, $titulo): void {
            $libro = new Writer;
            $libro->openToFile('php://output');
            if ($titulo !== null) {
                // El nombre de la hoja no admite : \ / ? * [ ] y se corta en 31 caracteres.
                $libro->getCurrentSheet()->setName(mb_substr(str_replace([':', '\\', '/', '?', '*', '[', ']'], '·', $titulo), 0, 31));
            }
            $libro->addRow(Row::fromValues($columnas, (new Style)->setFontBold()));
            foreach ($filas as $fila) {
                $libro->addRow(Row::fromValues($fila));
            }
            $libro->close();
        }, $nombre, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * PDF a partir de una vista Blade de `resources/views/exportaciones`, que usa la hoja común con el
     * membrete de la facultad.
     *
     * Va como descarga en streaming, igual que los otros dos formatos: Livewire solo reconoce como descarga
     * un `StreamedResponse` o un `BinaryFileResponse`, y con la respuesta normal de dompdf intentaba meter
     * el PDF dentro del JSON de la respuesta.
     *
     * @param  array<string, mixed>  $datos
     */
    public static function pdf(string $nombre, string $vista, array $datos, string $orientacion = 'portrait'): StreamedResponse
    {
        $pdf = Pdf::loadView($vista, $datos)->setPaper('letter', $orientacion);

        return response()->streamDownload(fn () => print ($pdf->output()), $nombre, ['Content-Type' => 'application/pdf']);
    }

    /** Deja un nombre de archivo sin acentos, espacios ni signos: `PRN115 · 01` → `prn115-01`. */
    public static function nombre(string $texto): string
    {
        return trim(preg_replace('/-+/', '-', preg_replace('/[^a-z0-9]+/', '-', mb_strtolower(
            iconv('UTF-8', 'ASCII//TRANSLIT', $texto) ?: $texto
        ))), '-') ?: 'exportacion';
    }
}
