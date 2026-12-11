<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\Quiz;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Builds the styled .xlsx that teachers download from the Results page.
 * Sheets: Results, Question analysis, Violations.
 */
class ResultsExport
{
    private const INK = '2B1D4A';
    private const SOFT = '6A5C85';
    private const MARIGOLD = 'FFB627';
    private const MARIGOLD_DEEP = 'E89F0B';
    private const LINE = 'EBDFD2';
    private const PLUM_TINT = 'F1EBFA';
    private const ROW_ALT = 'FFFBF6';

    private const GREEN_BG = 'DDF4EA';
    private const GREEN_TX = '0F5F49';
    private const AMBER_BG = 'FFF1CC';
    private const AMBER_TX = '7A4F00';
    private const ROSE_BG = 'FDE6EE';
    private const ROSE_TX = 'B5224F';

    private const TYPES = ['mcq' => 'Multiple choice', 'true_false' => 'True or false', 'short' => 'Short answer'];
    private const REASONS = ['tab_hidden' => 'Switched tab', 'fullscreen_exit' => 'Left fullscreen', 'focus_lost' => 'Window lost focus'];

    public function build(Quiz $quiz): Spreadsheet
    {
        $questions = $quiz->questions()->get();
        $total = (float) $questions->sum('marks');

        $attempts = $quiz->attempts()->with(['answers', 'violations'])->get();
        // endReason() and deadline() read the quiz, so hand it over instead of loading it once per student
        $attempts->each(fn(Attempt $a) => $a->setRelation('quiz', $quiz));

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator('QuizForge')->setTitle($quiz->title . ' results');

        $this->resultsSheet($spreadsheet->getActiveSheet(), $quiz, $attempts, $total);
        $this->analysisSheet($spreadsheet->createSheet(), $quiz, $attempts, $questions);
        $this->violationsSheet($spreadsheet->createSheet(), $attempts);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /* ======================= Sheet 1: Results ======================= */

    private function resultsSheet(Worksheet $sheet, Quiz $quiz, Collection $attempts, float $total): void
    {
        $sheet->setTitle('Results');
        $sheet->getTabColor()->setRGB(self::MARIGOLD);
        $last = 'K';
        $headerRow = 7;

        $this->widths($sheet, [7, 28, 18, 32, 9, 9, 11, 12, 13, 22, 34]);
        $this->titleBlock(
            $sheet,
            $quiz->title,
            'Exported on ' . now()->format('j M Y, g:i A') . '. Times are shown in 12-hour format.',
            $last
        );

        $scored = $attempts
            ->filter(fn($a) => $this->isScored($a))
            ->sort(fn($a, $b) => [-(float) $a->score, mb_strtolower($a->student_name)] <=> [-(float) $b->score, mb_strtolower($b->student_name)])
            ->values();

        $others = $attempts
            ->reject(fn($a) => $this->isScored($a))
            ->sortBy(fn($a) => mb_strtolower($a->student_name))
            ->values();

        $rows = $scored->concat($others)->values();

        // summary tiles
        $scores = $scored->map(fn($a) => (float) $a->score);
        $none = $scores->isEmpty();

        $this->tile($sheet, 'A', 'B', 'Students finished', $scored->count());
        $this->tile($sheet, 'C', 'D', 'Average (out of ' . self::num($total) . ')', $none ? '-' : round($scores->avg(), 2));
        $this->tile($sheet, 'E', 'F', 'Highest', $none ? '-' : self::num($scores->max()));
        $this->tile($sheet, 'G', 'H', 'Lowest', $none ? '-' : self::num($scores->min()));
        $this->tile($sheet, 'I', 'K', 'Auto-submitted', $attempts->where('status', 'auto_submitted')->count());
        $sheet->getRowDimension(3)->setRowHeight(8);
        $sheet->getRowDimension(6)->setRowHeight(10);

        $this->headerRow($sheet, $headerRow, [
            'Rank',
            'Name',
            'Roll no',
            'Status',
            'Score',
            'Out of',
            'Percent',
            'Violations',
            'Time taken',
            'Submitted at',
            'Notes',
        ]);
        $sheet->freezePane('A' . ($headerRow + 1));

        if ($rows->isEmpty()) {
            $this->emptyRow($sheet, $headerRow + 1, $last, 'No students have joined this quiz yet.');
            $this->printSetup($sheet, $headerRow);

            return;
        }

        $first = $headerRow + 1;
        $lastRow = $headerRow + $rows->count();

        // base look for the whole table, then per-row touches on top
        $sheet->getStyle("A{$first}:{$last}{$lastRow}")->applyFromArray([
            'font' => ['color' => ['rgb' => self::INK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::LINE]]],
        ]);
        foreach (['A', 'E', 'F', 'G', 'H', 'I'] as $col) {
            $sheet->getStyle("{$col}{$first}:{$col}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sheet->getStyle("G{$first}:G{$lastRow}")->getNumberFormat()->setFormatCode('0%');

        $r = $headerRow;
        foreach ($rows as $i => $a) {
            $r++;
            $isScored = $this->isScored($a);
            $fraction = ($isScored && $total > 0) ? (float) $a->score / $total : null;
            $pending = $a->answers->where('grading_status', 'pending')->count();

            $rank = '-';
            if ($isScored) {
                $rank = 1 + $scored->filter(fn($x) => (float) $x->score > (float) $a->score)->count();
            }

            $this->putRow($sheet, $r, [
                $rank,
                $a->student_name,
                $a->roll_no,
                $this->statusLabel($a),
                $isScored ? self::num((float) $a->score) : '-',
                self::num($total),
                $fraction ?? '-',
                (int) $a->violation_count,
                $this->timeTaken($a, $quiz) ?? '-',
                $this->submittedAt($a) ?? '-',
                $pending > 0 ? $pending . ' short ' . ($pending === 1 ? 'answer' : 'answers') . ' not marked yet' : null,
            ]);

            if ($i % 2 === 1) {
                $this->fill($sheet, "A{$r}:{$last}{$r}", self::ROW_ALT);
            }

            if ($fraction !== null) {
                [$bg, $tx] = self::tone($fraction);
                foreach (['E', 'G'] as $col) {
                    $sheet->getStyle("{$col}{$r}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => $tx]],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                    ]);
                }
            }

            if ((int) $a->violation_count > 0) {
                $sheet->getStyle("H{$r}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => self::ROSE_TX]],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::ROSE_BG]],
                ]);
            }

            if ($a->isFinished() && $a->endReason() === 'violation') {
                $sheet->getStyle("D{$r}")->getFont()->getColor()->setRGB(self::ROSE_TX);
            }
        }

        $sheet->setAutoFilter("A{$headerRow}:{$last}{$lastRow}");

        $this->scoreSpread($sheet, $scored, $total, $lastRow + 3, $last);
        $this->printSetup($sheet, $headerRow);
    }

    /** A small table with text bars, so the teacher sees how the class did at a glance. */
    private function scoreSpread(Worksheet $sheet, Collection $scored, float $total, int $row, string $last): void
    {
        if ($scored->isEmpty() || $total <= 0) {
            return;
        }

        $bands = array_fill(0, 5, 0);
        foreach ($scored as $a) {
            $bands[self::band((float) $a->score / $total)]++;
        }
        $labels = ['0% to 19%', '20% to 39%', '40% to 59%', '60% to 79%', '80% to 100%'];
        $max = max($bands);

        $this->put($sheet, 'B', $row, 'How scores were spread');
        $sheet->getStyle("B{$row}:{$last}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => self::INK]],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::MARIGOLD]]],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(24);

        $row++;
        $this->put($sheet, 'B', $row, 'Score range');
        $this->put($sheet, 'C', $row, 'Students');
        $this->put($sheet, 'D', $row, 'Share of class');
        $sheet->getStyle("B{$row}:D{$row}")->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => self::SOFT]]]);

        foreach ([4, 3, 2, 1, 0] as $band) {
            $row++;
            $count = $bands[$band];

            $this->put($sheet, 'B', $row, $labels[$band]);
            $this->put($sheet, 'C', $row, $count);
            $this->put($sheet, 'D', $row, $count / $scored->count());
            $this->put($sheet, 'E', $row, self::bar($count, $max));
            $sheet->getStyle("D{$row}")->getNumberFormat()->setFormatCode('0%');
            $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$row}")->getFont()->getColor()->setRGB(self::MARIGOLD_DEEP);
        }
    }

    /* ======================= Sheet 2: Question analysis ======================= */

    private function analysisSheet(Worksheet $sheet, Quiz $quiz, Collection $attempts, Collection $questions): void
    {
        $sheet->setTitle('Question analysis');
        $sheet->getTabColor()->setRGB(self::INK);
        $last = 'L';
        $headerRow = 4;

        $finished = $attempts->filter(
            fn($a) => in_array($a->status, ['submitted', 'auto_submitted'], true) && $a->started_at
        );
        $n = $finished->count();
        $answers = $finished->flatMap(fn($a) => $a->answers)->groupBy('question_id');
        $anyPending = $finished->flatMap(fn($a) => $a->answers)->where('grading_status', 'pending')->isNotEmpty();

        $this->widths($sheet, [6, 58, 17, 8, 11, 12, 8, 12, 13, 14, 13, 20]);
        $this->titleBlock(
            $sheet,
            'Question analysis',
            $quiz->title . '. Based on ' . $n . ' ' . ($n === 1 ? 'student' : 'students') . ' who finished.'
            . ($anyPending ? ' Short answers not marked yet are left out of the marks.' : ''),
            $last
        );

        $this->headerRow($sheet, $headerRow, [
            '#',
            'Question',
            'Type',
            'Marks',
            'Fully correct',
            'Partly correct',
            'Wrong',
            'Not answered',
            'Not marked yet',
            '% fully correct',
            'Average marks',
            'How it went',
        ]);
        $sheet->freezePane('A' . ($headerRow + 1));

        if ($questions->isEmpty()) {
            $this->emptyRow($sheet, $headerRow + 1, $last, 'This quiz has no questions.');
            $this->printSetup($sheet, $headerRow);

            return;
        }

        $first = $headerRow + 1;
        $lastRow = $headerRow + $questions->count();

        $sheet->getStyle("A{$first}:{$last}{$lastRow}")->applyFromArray([
            'font' => ['color' => ['rgb' => self::INK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::LINE]]],
        ]);
        foreach (['A', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'] as $col) {
            $sheet->getStyle("{$col}{$first}:{$col}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sheet->getStyle("B{$first}:B{$lastRow}")->getAlignment()->setWrapText(true);
        $sheet->getStyle("J{$first}:J{$lastRow}")->getNumberFormat()->setFormatCode('0%');

        $r = $headerRow;
        foreach ($questions as $i => $q) {
            $r++;
            $max = (float) $q->marks;
            $given = $answers->get($q->id, collect());
            $graded = $given->where('grading_status', 'graded');

            $full = $graded->filter(fn($x) => (float) $x->marks_awarded >= $max)->count();
            $partial = $graded->filter(fn($x) => (float) $x->marks_awarded > 0 && (float) $x->marks_awarded < $max)->count();
            $wrong = $graded->count() - $full - $partial;
            $pending = $given->where('grading_status', 'pending')->count();
            $blank = max(0, $n - $given->count());

            $fraction = $n > 0 ? $full / $n : null;
            $average = $n > 0 ? round($graded->sum(fn($x) => (float) $x->marks_awarded) / $n, 2) : null;

            $this->putRow($sheet, $r, [
                $i + 1,
                $q->body,
                self::TYPES[$q->type] ?? $q->type,
                self::num($max),
                $full,
                $partial,
                $wrong,
                $blank,
                $pending,
                $fraction ?? '-',
                $average ?? '-',
                $fraction === null ? '-' : ($fraction >= 0.8 ? 'Most got it right' : ($fraction >= 0.5 ? 'Mixed' : 'Most missed it')),
            ]);

            if ($i % 2 === 1) {
                $this->fill($sheet, "A{$r}:{$last}{$r}", self::ROW_ALT);
            }

            if ($fraction !== null) {
                [$bg, $tx] = self::tone($fraction);
                foreach (['J', 'L'] as $col) {
                    $sheet->getStyle("{$col}{$r}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => $tx]],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                    ]);
                }
                $sheet->getStyle("L{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }

        $sheet->setAutoFilter("A{$headerRow}:{$last}{$lastRow}");
        $this->printSetup($sheet, $headerRow);
    }

    /* ======================= Sheet 3: Violations ======================= */

    private function violationsSheet(Worksheet $sheet, Collection $attempts): void
    {
        $sheet->setTitle('Violations');
        $sheet->getTabColor()->setRGB(self::ROSE_TX);
        $last = 'F';
        $headerRow = 4;

        $events = collect();
        foreach ($attempts->sortBy(fn($a) => mb_strtolower($a->student_name)) as $a) {
            foreach ($a->violations->sortBy(fn($v) => $v->occurred_at?->getTimestamp() ?? 0) as $v) {
                $events->push([$a, $v]);
            }
        }
        $students = $events->map(fn($e) => $e[0]->id)->unique()->count();

        $this->widths($sheet, [28, 18, 22, 24, 18, 20]);
        $this->titleBlock(
            $sheet,
            'Violations',
            $events->count() . ' ' . ($events->count() === 1 ? 'event' : 'events') . ' from ' . $students . ' '
            . ($students === 1 ? 'student' : 'students')
            . '. Leaving the quiz screen for more than 3 seconds counts as a violation. Every third short absence counts too.',
            $last
        );

        $this->headerRow($sheet, $headerRow, ['Student', 'Roll no', 'Time', 'What happened', 'Away for (seconds)', 'Length']);
        $sheet->freezePane('A' . ($headerRow + 1));

        if ($events->isEmpty()) {
            $this->emptyRow($sheet, $headerRow + 1, $last, 'No violations were recorded.');
            $this->printSetup($sheet, $headerRow);

            return;
        }

        $first = $headerRow + 1;
        $lastRow = $headerRow + $events->count();

        $sheet->getStyle("A{$first}:{$last}{$lastRow}")->applyFromArray([
            'font' => ['color' => ['rgb' => self::INK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::LINE]]],
        ]);
        foreach (['E', 'F'] as $col) {
            $sheet->getStyle("{$col}{$first}:{$col}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $r = $headerRow;
        foreach ($events as $i => [$a, $v]) {
            $r++;
            $over = $v->severity === 'major';

            $this->putRow($sheet, $r, [
                $a->student_name,
                $a->roll_no,
                $v->occurred_at?->format('j M, g:i:s A') ?? '-',
                self::REASONS[$v->reason] ?? 'Left the quiz screen',
                (int) $v->duration_seconds,
                $over ? 'Over 3 seconds' : 'Within 3 seconds',
            ]);

            if ($i % 2 === 1) {
                $this->fill($sheet, "A{$r}:{$last}{$r}", self::ROW_ALT);
            }

            if ($over) {
                $sheet->getStyle("F{$r}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => self::ROSE_TX]],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::ROSE_BG]],
                ]);
            }
        }

        $sheet->setAutoFilter("A{$headerRow}:{$last}{$lastRow}");
        $this->printSetup($sheet, $headerRow);
    }

    /* ======================= Building blocks ======================= */

    private function titleBlock(Worksheet $sheet, string $title, string $subtitle, string $lastCol): void
    {
        $sheet->mergeCells("A1:{$lastCol}1");
        $this->put($sheet, 'A', 1, $title);
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 20, 'color' => ['rgb' => self::INK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::MARIGOLD]]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        $sheet->mergeCells("A2:{$lastCol}2");
        $this->put($sheet, 'A', 2, $subtitle);
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['size' => 10, 'color' => ['rgb' => self::SOFT]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $sheet->setShowGridlines(false);
    }

    /** One summary tile: a small label over a big value, spread across a few columns. */
    private function tile(Worksheet $sheet, string $from, string $to, string $label, $value): void
    {
        $sheet->mergeCells("{$from}4:{$to}4");
        $sheet->mergeCells("{$from}5:{$to}5");
        $this->put($sheet, $from, 4, $label);
        $this->put($sheet, $from, 5, $value);

        $sheet->getStyle("{$from}4:{$to}5")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::PLUM_TINT]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => 'FFFFFF']]],
        ]);
        $sheet->getStyle("{$from}4:{$to}4")->applyFromArray(['font' => ['size' => 9, 'color' => ['rgb' => self::SOFT]]]);
        $sheet->getStyle("{$from}5:{$to}5")->applyFromArray(['font' => ['size' => 18, 'bold' => true, 'color' => ['rgb' => self::INK]]]);
        $sheet->getRowDimension(4)->setRowHeight(18);
        $sheet->getRowDimension(5)->setRowHeight(32);
    }

    private function headerRow(Worksheet $sheet, int $row, array $labels): void
    {
        $this->putRow($sheet, $row, $labels);
        $last = Coordinate::stringFromColumnIndex(count($labels));

        $sheet->getStyle("A{$row}:{$last}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::INK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::MARIGOLD]]],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(28);
    }

    private function emptyRow(Worksheet $sheet, int $row, string $lastCol, string $message): void
    {
        $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
        $this->put($sheet, 'A', $row, $message);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => self::SOFT]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(36);
    }

    private function fill(Worksheet $sheet, string $range, string $rgb): void
    {
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rgb);
    }

    private function widths(Worksheet $sheet, array $widths): void
    {
        foreach ($widths as $i => $width) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($width);
        }
    }

    /** Decoration only: if printing options are not supported, the export still works. */
    private function printSetup(Worksheet $sheet, int $headerRow): void
    {
        try {
            $setup = $sheet->getPageSetup();
            $setup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
            $setup->setPaperSize(PageSetup::PAPERSIZE_A4);
            $setup->setFitToWidth(1);
            $setup->setFitToHeight(0);
            $setup->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);
            $setup->setFitToPage(true);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Student text must never be read as a formula, so strings are always written as plain text.
     * Numbers stay numbers. null and empty strings leave the cell empty.
     */
    private function put(Worksheet $sheet, string $col, int $row, $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (is_int($value) || is_float($value)) {
            $sheet->setCellValue($col . $row, $value);

            return;
        }

        $sheet->setCellValueExplicit($col . $row, (string) $value, DataType::TYPE_STRING);
    }

    private function putRow(Worksheet $sheet, int $row, array $values): void
    {
        foreach (array_values($values) as $i => $value) {
            $this->put($sheet, Coordinate::stringFromColumnIndex($i + 1), $row, $value);
        }
    }

    /* ======================= Small pure helpers ======================= */

    private function isScored(Attempt $a): bool
    {
        return in_array($a->status, ['submitted', 'auto_submitted'], true) && $a->score !== null;
    }

    private function statusLabel(Attempt $a): string
    {
        if (!$a->isFinished()) {
            return $a->status === 'in_progress' ? 'Still attempting' : 'Waiting in lobby';
        }

        return match ($a->endReason()) {
            'violation' => 'Auto-submitted (left quiz screen)',
            'teacher_ended' => 'Ended by teacher',
            'time_up' => 'Time ran out',
            'missed' => 'Did not start',
            default => 'Submitted',
        };
    }

    /** Capped at the quiz duration: a student who closed the browser would otherwise show hours. */
    private function timeTaken(Attempt $a, Quiz $quiz): ?string
    {
        if (!$a->started_at || !$a->submitted_at) {
            return null;
        }

        $start = $a->started_at->getTimestamp();
        $end = min($a->submitted_at->getTimestamp(), $start + $quiz->duration_minutes * 60);

        return self::duration(max(0, $end - $start));
    }

    private function submittedAt(Attempt $a): ?string
    {
        if (!$a->submitted_at || $a->status === 'missed') {
            return null;
        }

        $at = $a->submitted_at;
        $deadline = $a->deadline();

        // time ran out and the system finalized it later: show when the time actually ended
        if ($a->endReason() === 'time_up' && $deadline && $at->gt($deadline)) {
            $at = $deadline;
        }

        return $at->format('j M, g:i:s A');
    }

    public static function num(float|int $value): int|float
    {
        $value = round((float) $value, 2);

        return floor($value) == $value ? (int) $value : $value;
    }

    public static function duration(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;

        return $minutes > 0 ? "{$minutes}m {$rest}s" : "{$rest}s";
    }

    /** 0 to 4: which 20% band a fraction (0 to 1) falls in. */
    public static function band(float $fraction): int
    {
        $percent = (int) floor(round($fraction * 100, 6));

        return max(0, min(4, intdiv($percent, 20)));
    }

    /** [background, text] colors: green from 75%, amber from 50%, rose below. */
    public static function tone(float $fraction): array
    {
        if ($fraction >= 0.75) {
            return [self::GREEN_BG, self::GREEN_TX];
        }

        return $fraction >= 0.5 ? [self::AMBER_BG, self::AMBER_TX] : [self::ROSE_BG, self::ROSE_TX];
    }

    public static function bar(int $count, int $max, int $width = 30): string
    {
        if ($count <= 0 || $max <= 0) {
            return '';
        }

        $length = $max > $width ? max(1, (int) round($count / $max * $width)) : $count;

        return str_repeat('█', $length);
    }
}
