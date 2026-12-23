<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PharData;
use Throwable;

class ReportWorkbook
{
    public function create(array $data, bool $owner): string
    {
        $filters = $data['filters'];
        $totals = $data['totals'];
        $sheets = [
            'الملخص' => [
                ['الفترة', $filters['from'], $filters['to']], ['الوضع', $filters['mode'] === 'live' ? 'فعلي' : 'تجريبي'],
                ['المؤشر', 'القيمة'], ['المبيعات قبل الاسترداد بالريال', ($totals['revenue'] + $data['refunds']) / 100],
                ['المستردات', $data['refunds'] / 100], ['الإيرادات', $totals['revenue'] / 100], ['الضريبة', $data['tax'] / 100],
                ['المصاريف', $data['expenses']->sum('amount') / 100], ['الربح التقديري', $data['profit'] / 100],
                ['المعلمون الجدد', (int) $totals['teachers']], ['اشتراكات جديدة', (int) $totals['subscriptions']],
                ['مشاهدات الملفات', (int) $totals['previews']], ['التحميلات', (int) $totals['downloads']],
                ['المعلمون الذين سجلوا الدخول', $data['logins']], ['الاشتراكات النشطة حاليًا', (int) $data['subscriptions']->active],
            ],
            'المقررات' => [['المقرر', 'عمليات الاشتراك', 'عدد المعلمين']],
            'الباقات' => [['الباقة', 'عدد الدفعات', 'الإيرادات بالريال']],
            'التحميلات' => [['الملف', 'المقرر', 'التحميلات']],
            'المشاهدات' => [['الملف', 'المقرر', 'المشاهدات']],
            'المؤشر' => [['من', 'إلى', $data['metrics'][$filters['metric']][0]]],
        ];
        foreach ($data['trend']['points'] as $point) {
            $sheets['المؤشر'][] = [$point['from'], $point['to'], $filters['metric'] === 'revenue' ? $point['value'] / 100 : $point['value']];
        }
        foreach ($data['courses'] as $row) {
            $sheets['المقررات'][] = [$row->name, (int) $row->purchases, (int) $row->teachers];
        }
        foreach ($data['plans'] as $row) {
            $sheets['الباقات'][] = [$row->plan_name, (int) $row->payments, $row->amount / 100];
        }
        foreach (['downloads' => 'التحميلات', 'previews' => 'المشاهدات'] as $metric => $label) {
            foreach ($data['rankings'][$metric] as $row) {
                $sheets[$label][] = [$row->name ?? 'ملف محذوف', $row->course ?? '—', (int) $row->hits];
            }
        }
        if ($owner && $filters['mode'] === 'live') {
            $sheets['المصاريف'] = [['البيان', 'التاريخ', 'المبلغ بالريال']];
            foreach ($data['expenses'] as $row) {
                $sheets['المصاريف'][] = [$row->description, $row->spent_on, $row->amount / 100];
            }
        }
        $directory = app()->runningUnitTests() ? storage_path('framework/testing/exports') : storage_path('app/private/exports');
        File::ensureDirectoryExists($directory, 0700);
        $path = $directory.'/'.Str::uuid().'.zip';
        try {
            $zip = new PharData($path);
            $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
            $root = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $sheetNs = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
            $zip['_rels/.rels'] = $root.'<Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>';
            $book = '<workbook xmlns="'.$sheetNs.'" xmlns:r="'.$rel.'"><sheets>';
            $types = '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
            $links = $root;
            $n = 0;
            foreach ($sheets as $title => $rows) {
                $n++;
                $book .= '<sheet name="'.$title.'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
                $links .= '<Relationship Id="rId'.$n.'" Type="'.$rel.'/worksheet" Target="worksheets/sheet'.$n.'.xml"/>';
                $types .= '<Override PartName="/xl/worksheets/sheet'.$n.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
                $xml = '<worksheet xmlns="'.$sheetNs.'"><sheetViews><sheetView workbookViewId="0" rightToLeft="1"/></sheetViews><cols><col min="1" max="3" width="35" customWidth="1"/></cols><sheetData>';
                foreach ($rows as $row) {
                    $xml .= '<row>';
                    foreach ($row as $cell) {
                        $xml .= is_string($cell) ? '<c t="inlineStr"><is><t>'.htmlspecialchars($cell, ENT_XML1 | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8').'</t></is></c>' : '<c><v>'.$cell.'</v></c>';
                    }
                    $xml .= '</row>';
                }
                $zip['xl/worksheets/sheet'.$n.'.xml'] = $xml.'</sheetData></worksheet>';
            }
            $zip['xl/workbook.xml'] = $book.'</sheets></workbook>';
            $zip['xl/_rels/workbook.xml.rels'] = $links.'</Relationships>';
            $zip['[Content_Types].xml'] = $types.'</Types>';
            unset($zip);

            return $path;
        } catch (Throwable $error) {
            File::delete($path);
            throw $error;
        }
    }
}
