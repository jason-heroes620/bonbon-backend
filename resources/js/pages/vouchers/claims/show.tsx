import { DataTable } from "@/components/datatable/data-table";
import { Button } from "@/components/ui/button";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import AppLayout from "@/layouts/AppLayout";
import type { VoucherClaimUser } from "@/types";
import type { ColumnDef } from "@tanstack/react-table";
import { router } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";

const MONTHS = [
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

type Props = {
    voucher: {
        voucher_id: string;
        voucher_name: string;
        vendor_name: string | null;
    };
    month: number;
    year: number;
};

const columns: ColumnDef<VoucherClaimUser>[] = [
    {
        accessorKey: "first_name",
        header: "First Name",
        cell: ({ row }) => row.original.first_name || "-",
    },
    {
        accessorKey: "last_name",
        header: "Last Name",
        cell: ({ row }) => row.original.last_name || "-",
    },
    {
        accessorKey: "contact_no",
        header: "Phone No.",
        cell: ({ row }) => row.original.contact_no || "-",
    },
    {
        accessorKey: "email",
        header: "Email",
        cell: ({ row }) => row.original.email || "-",
    },
    {
        accessorKey: "age",
        header: "Age",
        cell: ({ row }) => row.original.age ?? "-",
    },
];

const tableOptions = {
    showSearch: false,
    showFilters: false,
    showPagination: true,
    defaultPageSize: 10,
};

const ClaimsShow = ({ voucher, month, year }: Props) => {
    const query = `month=${month}&year=${year}`;

    return (
        <AppLayout>
            <div className="flex w-full px-4 py-2">
                <div className="flex-1">
                    <div className="flex items-center gap-3 rounded-md bg-[#3730A3]/20 px-4 py-2">
                        <Button
                            variant="ghost"
                            size="icon"
                            onClick={() =>
                                router.visit(route("voucher-claims.index"))
                            }
                        >
                            <ArrowLeft />
                        </Button>
                        <div>
                            <h2 className="text-lg font-bold text-[#3730A3]">
                                {voucher.voucher_name}
                            </h2>
                            <p className="text-sm text-gray-600">
                                {voucher.vendor_name ?? "-"} ·{" "}
                                {MONTHS[month - 1]} {year}
                            </p>
                        </div>
                    </div>
                    <div className="mt-4">
                        <Tabs defaultValue="claims" className="w-full">
                            <TabsList className="w-full md:w-1/3">
                                <TabsTrigger
                                    value="claims"
                                    className="py-3 data-[state=active]:bg-primary data-[state=active]:text-white"
                                >
                                    Claims
                                </TabsTrigger>
                                <TabsTrigger
                                    value="redemptions"
                                    className="py-3 data-[state=active]:bg-primary data-[state=active]:text-white"
                                >
                                    Redemptions
                                </TabsTrigger>
                            </TabsList>
                            <TabsContent value="claims">
                                <DataTable
                                    columns={columns}
                                    endpoint={`/voucher-claims/${voucher.voucher_id}/claims?${query}`}
                                    options={tableOptions}
                                />
                            </TabsContent>
                            <TabsContent value="redemptions">
                                <DataTable
                                    columns={columns}
                                    endpoint={`/voucher-claims/${voucher.voucher_id}/redemptions?${query}`}
                                    options={tableOptions}
                                />
                            </TabsContent>
                        </Tabs>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
};

export default ClaimsShow;
