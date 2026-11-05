import { DataTable } from "@/components/datatable/data-table";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import AppLayout from "@/layouts/AppLayout";
import type { VoucherClaimSummary } from "@/types";
import type { ColumnDef } from "@tanstack/react-table";
import { router } from "@inertiajs/react";
import { useMemo, useState } from "react";

export const MONTHS = [
    "January",
    "February",
    "March",
    "April",
    "May",
    "June",
    "July",
    "August",
    "September",
    "October",
    "November",
    "December",
];

const today = new Date();
const YEARS = Array.from(
    { length: 6 },
    (_, index) => today.getFullYear() - 5 + index,
);

const ClaimsIndex = () => {
    const [month, setMonth] = useState(String(today.getMonth() + 1));
    const [year, setYear] = useState(String(today.getFullYear()));

    const period = useMemo(() => ({ month, year }), [month, year]);

    const columns = useMemo<ColumnDef<VoucherClaimSummary>[]>(
        () => [
            {
                accessorKey: "voucher_name",
                header: "Voucher Name",
                cell: ({ row }) => (
                    <button
                        type="button"
                        className="font-medium text-[#3730A3] hover:underline"
                        onClick={() =>
                            router.visit(
                                route("voucher-claims.show", {
                                    voucher: row.original.voucher_id,
                                    month,
                                    year,
                                }),
                            )
                        }
                    >
                        {row.original.voucher_name}
                    </button>
                ),
            },
            {
                accessorKey: "total_claims",
                header: "Claims",
                cell: ({ row }) => row.original.total_claims,
            },
            {
                accessorKey: "total_redemptions",
                header: "Redemptions",
                cell: ({ row }) => row.original.total_redemptions,
            },
        ],
        [month, year],
    );

    return (
        <AppLayout>
            <div className="flex w-full px-4 py-2">
                <div className="flex-1">
                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-md bg-[#3730A3]/20 px-4 py-2">
                        <h2 className="text-lg font-bold text-[#3730A3]">
                            Claims &amp; Redemptions
                        </h2>
                        <div className="flex items-center gap-2">
                            <Select value={month} onValueChange={setMonth}>
                                <SelectTrigger className="w-36">
                                    <SelectValue placeholder="Month" />
                                </SelectTrigger>
                                <SelectContent>
                                    {MONTHS.map((label, index) => (
                                        <SelectItem
                                            key={label}
                                            value={String(index + 1)}
                                        >
                                            {label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Select value={year} onValueChange={setYear}>
                                <SelectTrigger className="w-28">
                                    <SelectValue placeholder="Year" />
                                </SelectTrigger>
                                <SelectContent>
                                    {YEARS.map((value) => (
                                        <SelectItem
                                            key={value}
                                            value={String(value)}
                                        >
                                            {value}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <div className="mt-4">
                        <DataTable
                            columns={columns}
                            endpoint="/voucher-claims/all"
                            options={{
                                showSearch: true,
                                showFilters: false,
                                showPagination: true,
                                defaultPageSize: 10,
                                extraParams: period,
                            }}
                        />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
};

export default ClaimsIndex;
