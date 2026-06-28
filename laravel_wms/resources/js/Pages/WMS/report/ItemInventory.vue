<template>
    <WmsLayout>
        <div class="flex gap-6 p-6">
            <!-- Left Column: Suppliers -->
            <CardBox class="w-72 flex-shrink-0 bg-slate-800 border border-slate-700">
                <div class="mb-4">
                    <h3 class="text-lg font-semibold text-slate-100">Suppliers</h3>
                </div>

                <!-- Suppliers Scroll Container -->
                <div class="space-y-2">
                    <!-- All Suppliers Option -->
                    <div
                        class="p-3 rounded-lg cursor-pointer transition-colors"
                        :class="selectedSupplier === null ? 'bg-blue-600 text-white font-semibold' : 'bg-slate-700 text-slate-100 hover:bg-slate-600'"
                        @click="selectedSupplier = null"
                    >
                        <div class="flex items-center gap-3 justify-between">
                            <div class="text-sm">📋 All Suppliers</div>
                            <span class="text-xs bg-slate-600 text-slate-200 px-2 py-1 rounded">{{ supplierCounts['all'] || 0 }}</span>
                        </div>
                    </div>

                    <!-- Individual Suppliers - Paginated or All -->
                    <div class="max-h-80 overflow-y-auto space-y-2">
                        <div v-for="supplier in displayedSuppliers" :key="supplier.name"
                            class="p-3 rounded-lg cursor-pointer transition-colors"
                            :class="selectedSupplier === supplier.name ? 'bg-blue-600 text-white font-semibold' : 'bg-slate-700 text-slate-100 hover:bg-slate-600'"
                            @click="selectedSupplier = supplier.name"
                        >
                            <div class="flex items-center gap-3 ">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                    {{ supplier.name.charAt(0) }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-medium truncate">{{ supplier.name }}</div>
                                </div>
                                <span class="text-xs bg-slate-600 text-slate-200 px-2 py-1 rounded flex-shrink-0">{{ supplierCounts[supplier.name] || 0 }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination Controls -->
                    <div v-if="suppliers.length > 10" class="mt-4 pt-3 border-t border-slate-600 space-y-2">
                        <!-- Page Numbers -->
                        <div v-if="!showAllSuppliers" class="flex gap-1 flex-wrap">
                            <button v-for="page in totalPages" :key="page"
                                class="px-2 py-1 text-xs rounded transition-colors"
                                :class="currentSupplierPage === page ? 'bg-blue-600 text-white' : 'bg-slate-600 text-slate-200 hover:bg-slate-500'"
                                @click="currentSupplierPage = page"
                            >
                                {{ page }}
                            </button>
                        </div>

                        <!-- Show All Button -->
                        <button class="w-full px-3 py-2 text-xs rounded transition-colors bg-slate-700 text-slate-100 hover:bg-slate-600"
                            @click="showAllSuppliers = !showAllSuppliers"
                        >
                            {{ showAllSuppliers ? '📋 Paginate' : '👁 Show All' }}
                        </button>
                    </div>
                </div>
            </CardBox>

            <!-- Right Column: Inventory Table -->
            <CardBox class="flex-1" has-table>
                <SectionTitleLineWithButton :icon="'mdiListBox'" title="Inventory Report" main />
                <CoreTable

                    :table-rows="filteredTableRows"
                    :table-header="itemTableHeader"
                    searchable-fields="labelno,itemcode,description,supname"
                    :is-paginated="true"
                    :show-download-csv="true"
                    :show-total="false"
                    show-filter-modal
                >
                <template #safestocklevel="{ slotProp }">
                    <span>
                        {{ Number(slotProp.safestocklevel || 0).toLocaleString() }}
                    </span>
                </template>
                <template #total_unitweight="{ slotProp }">
                    <span>
                        {{ Number(slotProp.total_unitweight || 0).toFixed(2) }}
                    </span>
                </template>
            </CoreTable>

            </CardBox>
        </div>
    </WmsLayout>
    </template>

    <script setup>
    import { computed, ref } from "vue";
    import { usePage } from "@inertiajs/vue3";
    import WmsLayout from "@/Layouts/WmsLayout.vue";
    import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
    import CardBox from "@/Components/CardBox.vue";
    import CoreTable from "@/Components/CoreTable.vue";

    const props = defineProps({ list: Array });

    const page = usePage();
    const selectedSupplier = ref(null);
    const currentSupplierPage = ref(1);
    const showAllSuppliers = ref(false);
    const itemsPerPage = 10;

    const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
    const isWarehouseCold = computed(() => {
        return currentWarehouseObj.value?.warehouse_type === "cold";
    });

    const tableRows = computed(() => {
        const rows = Array.isArray(props.list) ? props.list : props.list?.data ?? [];
        return rows.map((r) => ({ ...r }));
    });

    // Extract unique suppliers from inventory
    const suppliers = computed(() => {
        const supplierMap = new Map();
        tableRows.value.forEach((item) => {
            const supName = item.supname || item.supplier_name || 'Unknown';
            if (supName && supName !== 'Unknown' && !supplierMap.has(supName)) {
                supplierMap.set(supName, {
                    name: supName,
                    code: item.supplier_code || '',
                });
            }
        });
        return Array.from(supplierMap.values());
    });

    // Calculate total pages for suppliers
    const totalPages = computed(() => {
        return Math.ceil(suppliers.value.length / itemsPerPage);
    });

    // Get displayed suppliers based on pagination or show all
    const displayedSuppliers = computed(() => {
        if (showAllSuppliers.value) {
            return suppliers.value;
        }
        const start = (currentSupplierPage.value - 1) * itemsPerPage;
        const end = start + itemsPerPage;
        return suppliers.value.slice(start, end);
    });

    // Count items per supplier
    const supplierCounts = computed(() => {
        const counts = { all: tableRows.value.length };
        tableRows.value.forEach((item) => {
            const supName = item.supname || item.supplier_name || 'Unknown';
            if (supName && supName !== 'Unknown') {
                counts[supName] = (counts[supName] || 0) + 1;
            }
        });
        return counts;
    });

    // Filter table rows based on selected supplier
    const filteredTableRows = computed(() => {
        if (selectedSupplier.value === null) {
            return tableRows.value;
        }
        return tableRows.value.filter(row => (row.supname || row.supplier_name) === selectedSupplier.value);
    });

    const itemTableHeader = computed(() => {
        const userHeader = [
            {label: "#", fieldName: "index", type: "index"},
            { label: "InvId", fieldName: "inventory_id" },
            { label: isWarehouseCold.value ? "Pallet No" : "Batch No", fieldName: "labelno" },
            { label: "Item Code", fieldName: "itemcode" },
            { label: "Description", fieldName: "description" },
            { label: "Qty", fieldName: "quantity", type: "number" },
            { label: "Qty UOM", fieldName: "quantityuom" },
             { label: "Supplier Name", fieldName: "supname" },
            { label: "Type", fieldName: "type" },
            { label: "Abc code", fieldName: "abccode" },
            { label: "Safe Stock Level", fieldName: "safestocklevel", type: "slot", slotName: "safestocklevel" },
            { label: "Min Replenishment Lvl", fieldName: "minreplenishmentlvl" },
            { label: "Max Replenishment Lvl", fieldName: "maxreplenishmentqty" },
            { label: "Location", fieldName: "loccode" },

        ];

        if (isWarehouseCold.value) {
            userHeader.splice(7, 0, {
                label: "Total Weight (kg)",
                fieldName: "total_unitweight",
                type: "slot",
                slotName: "total_unitweight",
            });
        }
        return userHeader;
    });
    </script>
