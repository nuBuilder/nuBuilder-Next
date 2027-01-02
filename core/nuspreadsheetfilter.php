<?php
declare(strict_types=1);
defined('NU_ROOT') || exit;

/** Read filter of NuSpreadsheet::read: only the first rows / columns are loaded. Required after the PhpSpreadsheet pack is loaded. */
final class NuSpreadsheetFilter implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter
{
	/** Cells left out because of the limits. */
	public int $lostRows = 0;
	public int $lostCols = 0;

	public function __construct(private int $rows, private int $cols) {}

	public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
	{
		if ($row > $this->rows) { $this->lostRows++; return false; }
		if (\PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($columnAddress) > $this->cols) { $this->lostCols++; return false; }
		return true;
	}
}
