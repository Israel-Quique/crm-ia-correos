<?php

namespace App\Http\Controllers;

use App\Models\AutomaticResponse;
use Illuminate\Database\Eloquent\Collection;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class AutomaticResponsesExportController extends Controller
{
    public function __invoke(): BinaryFileResponse
    {
        $responses = AutomaticResponse::query()
            ->orderBy('scope')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $path = tempnam(sys_get_temp_dir(), 'automatic-responses-');

        if ($path === false) {
            throw new RuntimeException('No se pudo preparar el archivo de respuestas automáticas.');
        }

        $archive = new ZipArchive();
        $opened = $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($opened !== true) {
            unlink($path);
            throw new RuntimeException('No se pudo crear el documento Word de respuestas automáticas.');
        }

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
                .'</Relationships>',
            'word/document.xml' => $this->documentXml($responses),
        ];

        foreach ($files as $name => $contents) {
            if (! $archive->addFromString($name, $contents)) {
                $archive->close();
                unlink($path);
                throw new RuntimeException('No se pudo completar el documento Word de respuestas automáticas.');
            }
        }

        if (! $archive->close()) {
            unlink($path);
            throw new RuntimeException('No se pudo guardar el documento Word de respuestas automáticas.');
        }

        return response()
            ->download($path, 'respuestas-automaticas.docx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ])
            ->deleteFileAfterSend(true);
    }

    private function documentXml(Collection $responses): string
    {
        $paragraphs = [
            $this->paragraph('Respuestas automáticas', 'title'),
            $this->paragraph('Generado el '.now()->format('d/m/Y H:i')),
            $this->paragraph('Total de respuestas: '.$responses->count()),
        ];

        foreach ($responses as $response) {
            $paragraphs[] = $this->paragraph($response->name, 'heading');
            $paragraphs[] = $this->paragraph(
                'Ámbito: '.ucfirst($response->scope ?? 'general')
                .' | Categoría: '.(['event' => 'Evento', 'quote' => 'Cotización', 'tracking' => 'Rastreo'][$response->type] ?? 'Otro')
                .' | Clave: '.$response->key
                .' | Estado: '.($response->active ? 'Activa' : 'Inactiva'),
            );
            $paragraphs[] = $this->paragraph('Respuesta:', 'label');
            $paragraphs[] = $this->paragraph($response->template);
        }

        if ($responses->isEmpty()) {
            $paragraphs[] = $this->paragraph('No hay respuestas automáticas configuradas.');
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.implode('', $paragraphs)
            .'<w:sectPr><w:pgSz w:w="12240" w:h="15840"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr>'
            .'</w:body></w:document>';
    }

    private function paragraph(string $text, string $kind = 'normal'): string
    {
        [$paragraphProperties, $runProperties] = match ($kind) {
            'title' => [
                '<w:pPr><w:jc w:val="center"/><w:spacing w:after="240"/></w:pPr>',
                '<w:rPr><w:b/><w:sz w:val="32"/><w:color w:val="17324D"/></w:rPr>',
            ],
            'heading' => [
                '<w:pPr><w:keepNext/><w:spacing w:before="260" w:after="80"/></w:pPr>',
                '<w:rPr><w:b/><w:sz w:val="26"/><w:color w:val="17324D"/></w:rPr>',
            ],
            'label' => [
                '<w:pPr><w:keepNext/><w:spacing w:before="100" w:after="40"/></w:pPr>',
                '<w:rPr><w:b/></w:rPr>',
            ],
            default => [
                '<w:pPr><w:spacing w:after="120"/></w:pPr>',
                '',
            ],
        };

        $textRuns = [];

        foreach (explode("\n", $text) as $index => $line) {
            if ($index > 0) {
                $textRuns[] = '<w:br/>';
            }

            $textRuns[] = '<w:t xml:space="preserve">'
                .htmlspecialchars($line, ENT_QUOTES | ENT_XML1, 'UTF-8')
                .'</w:t>';
        }

        return '<w:p>'.$paragraphProperties.'<w:r>'.$runProperties.implode('', $textRuns).'</w:r></w:p>';
    }
}
