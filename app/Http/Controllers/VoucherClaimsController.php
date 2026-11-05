<?php

namespace App\Http\Controllers;

use App\Models\UserVoucherClaims;
use App\Models\UserVouchers;
use App\Models\Vouchers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class VoucherClaimsController extends Controller
{
    /**
     * Vouchers > Claims & Redemptions.
     *
     * Terminology follows the schema, which is inverted from the intuitive reading:
     *  - a CLAIM is a row in `user_vouchers` (a user claims a voucher), dated by `created_at`
     *  - a REDEMPTION is a row in `user_voucher_claims` (the claimed voucher is used), dated by `claimed_at`
     */
    private const SORTABLE = ['voucher_name', 'total_claims', 'total_redemptions'];

    public function index()
    {
        return Inertia::render('vouchers/claims/index');
    }

    /**
     * DataTable endpoint: one row per voucher with the claim/redemption counts for the period.
     */
    public function showAll(Request $request)
    {
        [$start, $end] = $this->period($request);

        $query = Vouchers::query()
            ->leftJoin('vendors', 'vouchers.vendor_id', '=', 'vendors.vendor_id')
            ->select('vouchers.voucher_id', 'vouchers.voucher_name', 'vendors.vendor_name')
            ->selectRaw(
                '(SELECT COUNT(*) FROM user_vouchers uv
                    WHERE uv.voucher_id = vouchers.voucher_id
                      AND uv.created_at >= ? AND uv.created_at < ?) as total_claims',
                [$start, $end]
            )
            ->selectRaw(
                '(SELECT COUNT(*) FROM user_voucher_claims uvc
                    JOIN user_vouchers uv2 ON uv2.user_voucher_id = uvc.user_voucher_id
                    WHERE uv2.voucher_id = vouchers.voucher_id
                      AND uvc.claimed_at >= ? AND uvc.claimed_at < ?) as total_redemptions',
                [$start, $end]
            );

        $user = $request->user();
        if ($user && $user->role === 'vendor') {
            $query->where('vendors.user_id', $user->user_id);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('vouchers.voucher_name', 'like', "%{$search}%")
                    ->orWhere('vendors.vendor_name', 'like', "%{$search}%");
            });
        }

        $sortField = $request->input('sort.field');
        if ($sortField && in_array($sortField, self::SORTABLE, true)) {
            $query->orderBy($sortField, $request->input('sort.direction') === 'desc' ? 'desc' : 'asc');
        } else {
            $query->orderByDesc('total_claims');
        }
        $query->orderBy('vouchers.voucher_name');

        $perPage = (int) $request->input('per_page', 10);
        $vouchers = $query->paginate($perPage);

        return response()->json([
            'data' => $vouchers->items(),
            'meta' => $this->meta($vouchers),
        ]);
    }

    /**
     * Detail page: the selected voucher plus the month/year carried over from the list.
     */
    public function show(Request $request, string $voucher)
    {
        $this->authorizeVoucher($request, $voucher);
        [, , $month, $year] = $this->periodWithParts($request);

        $record = Vouchers::query()
            ->leftJoin('vendors', 'vouchers.vendor_id', '=', 'vendors.vendor_id')
            ->where('vouchers.voucher_id', $voucher)
            ->select('vouchers.voucher_id', 'vouchers.voucher_name', 'vendors.vendor_name')
            ->firstOrFail();

        return Inertia::render('vouchers/claims/show', [
            'voucher' => $record,
            'month' => $month,
            'year' => $year,
        ]);
    }

    /**
     * Detail tab (Claims): one row per claim of this voucher within the period.
     */
    public function claims(Request $request, string $voucher)
    {
        $this->authorizeVoucher($request, $voucher);
        [$start, $end] = $this->period($request);

        $rows = UserVouchers::query()
            ->join('users', 'user_vouchers.user_id', '=', 'users.user_id')
            ->where('user_vouchers.voucher_id', $voucher)
            ->where('user_vouchers.created_at', '>=', $start)
            ->where('user_vouchers.created_at', '<', $end)
            ->orderByDesc('user_vouchers.created_at')
            ->select('users.first_name', 'users.last_name', 'users.contact_no', 'users.email')
            ->selectRaw($this->birthYearExpression())
            ->paginate((int) $request->input('per_page', 10));

        return $this->userListResponse($rows);
    }

    /**
     * Detail tab (Redemptions): one row per redemption of this voucher within the period.
     */
    public function redemptions(Request $request, string $voucher)
    {
        $this->authorizeVoucher($request, $voucher);
        [$start, $end] = $this->period($request);

        $rows = UserVoucherClaims::query()
            ->join('user_vouchers', 'user_vouchers.user_voucher_id', '=', 'user_voucher_claims.user_voucher_id')
            ->join('users', 'users.user_id', '=', 'user_vouchers.user_id')
            ->where('user_vouchers.voucher_id', $voucher)
            ->where('user_voucher_claims.claimed_at', '>=', $start)
            ->where('user_voucher_claims.claimed_at', '<', $end)
            ->orderByDesc('user_voucher_claims.claimed_at')
            ->select('users.first_name', 'users.last_name', 'users.contact_no', 'users.email')
            ->selectRaw($this->birthYearExpression())
            ->paginate((int) $request->input('per_page', 10));

        return $this->userListResponse($rows);
    }

    /**
     * Resolve the month/year period into a half-open date range so the filters stay sargable.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function period(Request $request): array
    {
        [$start, $end] = $this->periodWithParts($request);

        return [$start, $end];
    }

    /**
     * Defaults to the current month/year when the request does not carry a valid period.
     *
     * @return array{0: Carbon, 1: Carbon, 2: int, 3: int}
     */
    private function periodWithParts(Request $request): array
    {
        $now = now();
        $month = (int) $request->input('month', $now->month);
        $year = (int) $request->input('year', $now->year);

        if ($month < 1 || $month > 12) {
            $month = $now->month;
        }
        if ($year < 2000 || $year > 2100) {
            $year = $now->year;
        }

        $start = Carbon::create($year, $month, 1)->startOfDay();

        return [$start, $start->copy()->addMonth(), $month, $year];
    }

    /**
     * Age is derived from `user_details.birth_year`; the column is nullable and the
     * detail row may be missing entirely, so the subquery is used instead of a join
     * to keep the paginated count correct.
     */
    private function birthYearExpression(): string
    {
        return '(SELECT ud.birth_year FROM user_details ud WHERE ud.user_id = users.user_id LIMIT 1) as birth_year';
    }

    private function userListResponse($paginator)
    {
        $currentYear = (int) now()->year;

        $data = collect($paginator->items())->map(function ($row) use ($currentYear) {
            $birthYear = $row->birth_year ?? null;

            return [
                'first_name' => $row->first_name,
                'last_name' => $row->last_name,
                'contact_no' => $row->contact_no,
                'email' => $row->email,
                'age' => $birthYear ? max(0, $currentYear - (int) $birthYear) : null,
            ];
        })->all();

        return response()->json([
            'data' => $data,
            'meta' => $this->meta($paginator),
        ]);
    }

    private function meta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ];
    }

    /**
     * Vendors may only inspect their own vouchers, mirroring VouchersController::showAll.
     */
    private function authorizeVoucher(Request $request, string $voucherId): void
    {
        $user = $request->user();
        if (!$user || $user->role !== 'vendor') {
            return;
        }

        $allowed = DB::table('vouchers')
            ->join('vendors', 'vendors.vendor_id', '=', 'vouchers.vendor_id')
            ->where('vouchers.voucher_id', $voucherId)
            ->where('vendors.user_id', $user->user_id)
            ->exists();

        if (!$allowed) {
            abort(403);
        }
    }
}
