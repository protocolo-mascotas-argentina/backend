<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportPhoneReportsRequest;
use App\Models\PhoneReport;
use App\Utils\Enums\PhoneReportChannel;
use App\Utils\Enums\PhoneReportReason;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminPhoneReportsController extends Controller
{
    /**
     * Sort keys exposed in the query string mapped to the column they order by.
     *
     * @var array<string, string>
     */
    private const SORTABLE_COLUMNS = [
        'id' => 'id',
        'telefono' => 'phone_normalized',
        'motivo' => 'reason',
        'canal' => 'channel',
        'fecha' => 'created_at',
    ];

    /** @var array<int, int> */
    private const PER_PAGE_OPTIONS = [25, 50, 100];

    private const DEFAULT_PER_PAGE = 50;

    public function index(Request $request): View
    {
        $this->authorize('view dashboard');

        $search = $request->filled('search') ? trim((string) $request->input('search')) : null;
        $reason = PhoneReportReason::tryFrom((string) $request->query('reason'));
        $sort = $this->resolveSort($request);
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $perPage = $this->resolvePerPage($request);

        $query = PhoneReport::query()->with('user');

        if ($search !== null && $search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('phone_raw', 'like', "%{$search}%")
                    ->orWhere('phone_normalized', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($reason !== null) {
            $query->where('reason', $reason->value);
        }

        $phoneReports = $query
            ->orderBy(self::SORTABLE_COLUMNS[$sort], $direction)
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.phone-reports.index', [
            'phoneReports' => $phoneReports,
            'search' => $search,
            'currentReason' => $reason,
            'reasons' => PhoneReportReason::cases(),
            'sort' => $sort,
            'direction' => $direction,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'stats' => $this->stats(),
        ]);
    }

    private function resolveSort(Request $request): string
    {
        $sort = $request->query('sort');

        if (is_string($sort) && array_key_exists($sort, self::SORTABLE_COLUMNS)) {
            return $sort;
        }

        return 'fecha';
    }

    private function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', (string) self::DEFAULT_PER_PAGE);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * Counters shown above the table; they ignore the active filters on purpose
     * so the numbers stay comparable between visits.
     *
     * @return array{total: int, numbers: int, repeated: int, recent: int}
     */
    private function stats(): array
    {
        $repeatedNumbers = PhoneReport::query()
            ->toBase()
            ->select('phone_normalized')
            ->groupBy('phone_normalized')
            ->havingRaw('COUNT(*) > 1');

        $repeated = $repeatedNumbers->newQuery()->fromSub($repeatedNumbers, 'repeated')->count();

        return [
            'total' => PhoneReport::query()->count(),
            'numbers' => PhoneReport::query()->distinct()->count('phone_normalized'),
            'repeated' => $repeated,
            'recent' => PhoneReport::query()->where('created_at', '>=', now()->subDays(7))->count(),
        ];
    }

    public function show(PhoneReport $phoneReport): View
    {
        $this->authorize('view dashboard');

        $phoneReport->load('user');

        // Get other reports for the same normalized phone number
        $relatedReports = PhoneReport::where('phone_normalized', $phoneReport->phone_normalized)
            ->where('id', '!=', $phoneReport->id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.phone-reports.show', [
            'phoneReport' => $phoneReport,
            'relatedReports' => $relatedReports,
        ]);
    }

    public function destroy(PhoneReport $phoneReport): RedirectResponse
    {
        $this->authorize('view dashboard');

        $phoneReport->delete();

        return redirect()
            ->route('admin.phone-reports.index')
            ->with('success', 'Reporte eliminado correctamente.');
    }

    public function showImportForm(): View
    {
        $this->authorize('view dashboard');

        return view('admin.phone-reports.import', [
            'reasons' => PhoneReportReason::cases(),
            'channels' => PhoneReportChannel::cases(),
        ]);
    }

    public function import(ImportPhoneReportsRequest $request): RedirectResponse
    {
        $this->authorize('view dashboard');

        $file = $request->file('csv_file');
        $skipDuplicates = $request->boolean('skip_duplicates', true);

        $handle = fopen($file->getPathname(), 'r');
        if ($handle === false) {
            return back()->with('error', 'No se pudo leer el archivo CSV.');
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return back()->with('error', 'El archivo CSV está vacío.');
        }

        // Normalize header to lowercase
        $header = array_map('strtolower', array_map('trim', $header));

        // Validate required columns
        $requiredColumns = ['phone_raw', 'reason', 'description'];
        $missingColumns = array_diff($requiredColumns, $header);
        if (! empty($missingColumns)) {
            fclose($handle);

            return back()->with('error', 'Faltan columnas requeridas: '.implode(', ', $missingColumns));
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $lineNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $lineNumber++;

            if (count($row) !== count($header)) {
                $errors[] = "Línea {$lineNumber}: número de columnas incorrecto.";

                continue;
            }

            $data = array_combine($header, $row);

            // Validate phone
            $phoneRaw = trim($data['phone_raw'] ?? '');
            if (empty($phoneRaw)) {
                $errors[] = "Línea {$lineNumber}: teléfono vacío.";

                continue;
            }

            // Validate reason
            $reasonValue = trim($data['reason'] ?? '');
            $reason = PhoneReportReason::tryFrom($reasonValue);
            if ($reason === null) {
                $errors[] = "Línea {$lineNumber}: motivo inválido '{$reasonValue}'.";

                continue;
            }

            // Validate channel (optional)
            $channelValue = trim($data['channel'] ?? '');
            $channel = ! empty($channelValue) ? PhoneReportChannel::tryFrom($channelValue) : null;

            // Normalize phone
            $phoneNormalized = PhoneReport::normalizePhone($phoneRaw);

            // Check for duplicates
            if ($skipDuplicates) {
                $exists = PhoneReport::where('phone_normalized', $phoneNormalized)
                    ->where('reason', $reason)
                    ->exists();

                if ($exists) {
                    $skipped++;

                    continue;
                }
            }

            PhoneReport::create([
                'user_id' => auth()->id(),
                'phone_raw' => $phoneRaw,
                'phone_normalized' => $phoneNormalized,
                'reason' => $reason,
                'channel' => $channel,
                'description' => trim($data['description'] ?? ''),
            ]);

            $imported++;
        }

        fclose($handle);

        $message = "Importación completada: {$imported} reportes importados.";
        if ($skipped > 0) {
            $message .= " {$skipped} duplicados omitidos.";
        }
        if (! empty($errors)) {
            $message .= ' '.count($errors).' errores encontrados.';
        }

        return redirect()
            ->route('admin.phone-reports.index')
            ->with('success', $message)
            ->with('import_errors', $errors);
    }
}
