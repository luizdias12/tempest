<?php

namespace App\Controller;

use App\Core\BaseController;
use App\Core\ErrorHandler;
use App\Core\Logger;
use App\Core\Request;
use App\Service\RelatorioService;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class RelatorioController extends BaseController
{
    public function indexView(Request $request): void
    {
        view('relatorios/index', [
            'title' => 'Relatorios',
        ]);
    }

    public function helpdeskView(Request $request): void
    {
        try {
            $data = trim((string) $request->query('data', ''));

            if ($data !== '') {
                $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
                if ($dt === false || $dt->format('Y-m-d') !== $data) {
                    $data = '';
                }
            }

            $registros = RelatorioService::resolvidosPorTecnico($data !== '' ? $data : null);

            view('relatorios/helpdesk', [
                'registros' => $registros,
                'data' => $data,
                'totalResolvidos' => array_sum(array_column($registros, 'resolvidos')),
                'totalAbertos' => array_sum(array_column($registros, 'abertos')),
                'title' => 'Relatórios do Helpdesk',
            ]);
        } catch (Throwable $e) {
            Logger::exception($e);

            ErrorHandler::handle(500, $e->getMessage(), false, $e);
        }
    }

    public function pendentesHardwareView(Request $request): void
    {
        try {

            $registros = RelatorioService::pendentesHardware();

            view('relatorios/pendentes-hardware', [
                'registros' => $registros,
                'title' => 'Relatório de Pendências de Hardware',
            ]);
        } catch (Throwable $e) {
            Logger::exception($e);

            ErrorHandler::handle(500, $e->getMessage(), false, $e);
        }
    }

    public function pendentesHardwareExport(Request $request): void
    {
        try {
            $registros = RelatorioService::pendentesHardware();

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Pendências de Hardware');

            $sheet->fromArray([['#', 'Filial', 'Grupo', 'Subgrupo', 'Total']], null, 'A1');
            $sheet->getStyle('A1:E1')->getFont()->setBold(true);

            $linha = 1;
            $sheetData = [];
            foreach ($registros as $registro) {
                $sheetData[] = [
                    $linha++,
                    initcap($registro['filial']),
                    initcap($registro['grupo']),
                    initcap($registro['subgrupo']),
                    (int) $registro['total'],
                ];
            }
            $sheet->fromArray($sheetData, null, 'A2');

            foreach (range('A', 'E') as $colLetter) {
                $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            }

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="pendentes_hardware_' . date('Ymd_His') . '.xlsx"');

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            exit;
        } catch (Throwable $e) {
            Logger::exception($e);

            ErrorHandler::handle(500, $e->getMessage(), false, $e);
        }
    }

    public function pendentesHardwarePdf(Request $request): void
    {
        try {
            $registros = RelatorioService::pendentesHardware();

            view('relatorios/pendentes-hardware-pdf', [
                'registros' => $registros,
                'title' => 'Pendências de Hardware',
            ], 'layouts/print');
        } catch (Throwable $e) {
            Logger::exception($e);

            ErrorHandler::handle(500, $e->getMessage(), false, $e);
        }
    }
}
