<?php

namespace App\Http\Controllers\Api\Setting;

use App\Http\Controllers\Concerns\RespondsWithEnvelope;
use App\Http\Controllers\Controller;
use App\Models\Master\Branch;
use App\Models\Master\Company;
use App\Models\Master\Department;
use App\Models\Master\Employee;
use App\Models\Master\OrgNode;
use App\Models\Master\Position;
use App\Models\Master\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

/** Hanya baca: catatan audit tidak bisa diubah atau dihapus lewat aplikasi. */
class AuditLogController extends Controller
{
    use RespondsWithEnvelope;

    /** Kolom berisi id yang ditampilkan sebagai nama */
    private const REFERENCES = [
        'company_id' => Company::class,
        'branch_id' => Branch::class,
        'department_id' => Department::class,
        'position_id' => Position::class,
        'unit_id' => Unit::class,
        'employee_id' => Employee::class,
        'assessor_employee_id' => Employee::class,
        'org_node_id' => OrgNode::class,
        'assessor_node_id' => OrgNode::class,
        'parent_id' => OrgNode::class,
        'user_id' => User::class,
        'assessed_by' => User::class,
    ];

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'event' => ['nullable', 'string', 'max:50'],
            'subject' => ['nullable', 'string', 'max:50'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = Activity::query()
            ->with('causer')
            ->when($request->filled('search'), function ($q) use ($request) {
                $like = '%'.$request->input('search').'%';
                $q->where(fn ($w) => $w->where('properties->label', 'like', $like)
                    ->orWhereIn('causer_id', User::query()->select('id')->where('name', 'like', $like)));
            })
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->input('event')))
            // "Sesi" = login dan login gagal; kejadian itu tidak ikut terhitung sebagai perubahan Pengguna
            ->when($request->filled('subject'), fn ($q) => $request->input('subject') === 'Sesi'
                ? $q->where('log_name', 'auth')
                : $q->where('log_name', '!=', 'auth')->where('subject_type', 'like', '%\\'.$request->input('subject')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('to')))
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        $names = $this->resolveNames($page->getCollection());

        $readable = fn (array $values) => collect($values)
            ->map(fn ($value, $key) => is_string($value) ? ($names[$key][$value] ?? $value) : $value)
            ->all();

        return response()->json([
            ...$this->ok('Audit log berhasil diambil.'),
            'data' => $page->getCollection()->map(fn (Activity $a) => [
                'id' => $a->id,
                'event' => $a->event,
                'subject' => $a->subject_type ? class_basename($a->subject_type) : null,
                'label' => $a->properties['label'] ?? null,
                'causer' => $a->causer?->name,
                'ip' => $a->properties['ip'] ?? null,
                'old' => (object) $readable($a->properties['old'] ?? []),
                'new' => (object) $readable($a->properties['attributes'] ?? []),
                'created_at' => $a->created_at,
            ])->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    /** @return array<string, array<string, string>> kolom => [id => nama], sekali query per jenis */
    private function resolveNames($activities): array
    {
        $ids = [];
        foreach ($activities as $activity) {
            foreach (['old', 'attributes'] as $side) {
                foreach ($activity->properties[$side] ?? [] as $key => $value) {
                    if (isset(self::REFERENCES[$key]) && is_string($value)) {
                        $ids[$key][$value] = true;
                    }
                }
            }
        }

        $names = [];
        foreach ($ids as $key => $set) {
            $model = self::REFERENCES[$key];
            $rows = $model::query()->whereKey(array_keys($set))->get();
            $names[$key] = $rows->mapWithKeys(fn ($row) => [
                $row->getKey() => $row->name ?: ($row instanceof OrgNode ? $row->position?->name : null) ?: $row->getKey(),
            ])->all();
        }

        return $names;
    }
}
