<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\RestaurantTable;
use App\Models\TableSession;
use App\Services\TableSessionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TableSessionController extends Controller
{
    public function __construct(
        protected TableSessionService $tableSessionService
    ) {}

    public function index(Request $request)
    {
        $branchIds = $this->accessibleBranchIds();

        abort_if(empty($branchIds), 403, 'You do not have access to any branches.');

        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'restaurant_table_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:active,closed'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        if (
            !empty($filters['branch_id']) &&
            !in_array((int) $filters['branch_id'], $branchIds, true)
        ) {
            abort(403, 'You do not have access to this branch.');
        }

        $filters['restaurant_id'] = $this->restaurantId();
        $filters['branch_ids'] = $branchIds;

        $sessions = $this->tableSessionService->paginate(
            $filters,
            15
        );

        $branches = Branch::query()
            ->whereIn('id', $branchIds)
            ->orderBy('name')
            ->get();

        $tables = RestaurantTable::query()
            ->whereIn('branch_id', $branchIds)
            ->where('is_active', true)
            ->orderBy('table_number')
            ->get();

        return view('backend.table-sessions.index', compact(
            'sessions',
            'branches',
            'tables',
            'filters'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'restaurant_table_id' => [
                'required',
                'integer',
                'exists:restaurant_tables,id',
            ],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'guest_count' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $table = RestaurantTable::query()
            ->findOrFail($data['restaurant_table_id']);

        abort_unless(
            in_array(
                (int) $table->branch_id,
                $this->accessibleBranchIds(),
                true
            ),
            403,
            'You do not have access to this table.'
        );

        $this->tableSessionService->openSession(
            $data,
            (int) auth()->id()
        );

        return redirect()
            ->route('admin.table-sessions.index')
            ->with('success', 'Table session opened successfully.');
    }

    public function close(Request $request, int $session)
    {
        $tableSession = $this->tableSessionService->findById($session);

        abort_unless($tableSession, 404);

        abort_unless(
            in_array(
                (int) $tableSession->restaurantTable->branch_id,
                $this->accessibleBranchIds(),
                true
            ),
            403,
            'You do not have access to this table session.'
        );

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->tableSessionService->closeSession(
            $tableSession->id,
            $data['notes'] ?? null
        );

        return redirect()
            ->route('admin.table-sessions.index')
            ->with('success', 'Table session closed successfully.');
    }

    private function restaurantId(): int
    {
        $user = auth()->user();

        if ($user->hasRole('super_admin')) {
            $restaurantId = session('selected_restaurant_id');

            abort_unless($restaurantId, 403, 'Please select a restaurant first.');

            return (int) $restaurantId;
        }

        abort_unless($user->restaurant_id, 403);

        return (int) $user->restaurant_id;
    }

    private function accessibleBranchIds(): array
    {
        $user = auth()->user();
        $restaurantId = $this->restaurantId();

        $query = Branch::query()
            ->where('restaurant_id', $restaurantId);

        if (
            $user->hasRole('super_admin') ||
            $user->hasRole('restaurant_admin')
        ) {
            return $query->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return DB::table('user_branches')
            ->join('branches', 'branches.id', '=', 'user_branches.branch_id')
            ->where('user_branches.user_id', $user->id)
            ->where('user_branches.status', 'active')
            ->where('branches.restaurant_id', $restaurantId)
            ->whereNull('branches.deleted_at')
            ->pluck('branches.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
