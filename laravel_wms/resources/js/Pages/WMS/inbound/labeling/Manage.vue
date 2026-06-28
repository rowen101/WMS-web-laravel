<template>
    <WmsLayout>
        <CardBox is-form @submit.prevent="handleSubmit">
            <SectionTitleLineWithButton
                :icon="'mdiTagMultiple'"
                :title="'Batch Tagging for ' + form.receiptno"
                main
            >
             <BaseButton
                        type="button"
                        @click="closeBatchModal"
                        :icon="'mdiArrowLeft'"
                        label="Back"
                        color="contrast"
                        rounded-full
                        small
                    />
            </SectionTitleLineWithButton>
            <!-- Tabs Header -->
            <div v-if="isInlineLabeling" class="mb-2">


                <div class="mt-5">
                    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
                        <div class="bg-gray-50 px-5 py-3 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 mr-3">
                                        {{ currentBatchItem?.itemcode || "N/A" }}
                                    </span>
                                    <span class="text-sm font-medium text-gray-700">
                                        {{ currentBatchItem?.description || "No description" }}
                                    </span>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                    {{ currentBatchItem?.qtyuom || "EA" }}
                                </span>
                            </div>
                        </div>

                        <div class="p-5">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Shelf Life</label>
                                        <div class="flex items-center">
                                            <span class="text-lg font-semibold text-gray-900 mr-2">
                                                {{ currentBatchItem?.shelflife || "N/A" }}
                                            </span>
                                            <span class="text-sm text-gray-600">
                                                {{ currentBatchItem?.shelflifeunit || "" }}
                                            </span>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Batch Strategy</label>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-800">
                                            {{ currentBatchItem?.batchfindstrategy || "Default" }}
                                        </span>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Batch Unit Qty</label>
                                        <div class="flex items-center">
                                            <span class="text-lg font-semibold text-gray-900 mr-2">
                                                {{ currentBatchItem?.unitqtyperbatch || "N/A" }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Lot Information</label>
                                        <div class="space-y-2">
                                            <div class="flex items-center">
                                                <span class="text-sm text-gray-700 min-w-[100px]">Format:</span>
                                                <span class="text-sm font-medium text-gray-900">
                                                    {{ currentBatchItem?.lotformat || "Standard" }}
                                                </span>
                                            </div>
                                            <div class="flex items-center">
                                                <span class="text-sm text-gray-700 min-w-[100px]">Date:</span>
                                                <span class="text-sm font-medium text-gray-900">
                                                    {{ currentBatchItem?.lotformatdate || "N/A" }}
                                                </span>
                                            </div>
                                            <div class="flex items-center">
                                                <span class="text-sm text-gray-700 min-w-[100px]">Qty Received:</span>
                                                <span class="text-sm font-medium text-gray-900">
                                                    {{ currentBatchItem?.qtyreceived || "N/A" }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-6 mt-5">
                    <div v-if="batchLoading" class="w-full py-12">
                        <div class="flex flex-col items-center justify-center">
                            <div class="w-10 h-10 border-4 border-blue-200 border-t-blue-600 rounded-full animate-spin mb-4"></div>
                            <p class="text-sm text-gray-500">Loading items...</p>
                        </div>
                    </div>

                    <div v-else class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col max-h-[500px]">
                        <div class="overflow-y-auto flex-1">
                            <CoreTable
                                :table-rows="filteredBatchItems"
                                :table-header="batchSelectionTableHeader"
                                table-name="active-items-selection-inline"
                                :is-paginated="false"
                                :rows-to-display-on-open="9999"
                                :show-total="false"
                                :show-download-csv="false"
                                :has-sub-rows="true"
                                :is-expanded="true"
                                class="w-full"
                            >
                                <template #qtyreceived="{ slotProp }">
                                    <div class="px-2">
                                        <span v-if="!slotProp.isSubRow" class="text-sm font-medium text-gray-900">
                                            {{ slotProp.qtyreceived ?? 0 }}
                                        </span>
                                    </div>
                                </template>

                                <template #batchQty="{ slotProp }">
                                    <div class="px-2">
                                        <input
                                            v-model="slotProp.unitqtyperbatch"
                                            type="number"
                                            :placeholder="isWarehouseCold ? 'Units' : 'Qty'"
                                            class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-100 cursor-not-allowed"
                                            :disabled="!isBatchItemSelected(slotProp.id)"
                                            readonly
                                            @focus="ensureItemSelected(slotProp)"
                                            @input="slotProp.batchQty = slotProp.unitqtyperbatch"
                                        />
                                    </div>
                                </template>

                                <template #lotnoInput="{ slotProp }">
                                    <div class="px-2 relative">
                                        <input
                                            v-model="slotProp.lotno"
                                            type="text"
                                            placeholder="Enter Lot No"
                                            class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                            :disabled="!isBatchItemSelected(slotProp.id)"
                                            @focus="ensureItemSelected(slotProp)"
                                            @input="syncLotNo(slotProp)"
                                            @blur="handleLotNoFetch(slotProp)"
                                            @keydown.enter.prevent="handleLotNoFetch(slotProp)"
                                        />
                                        <div v-if="slotProp.isFetchingDates" class="absolute right-2 top-1/2 transform -translate-y-1/2">
                                            <div class="w-4 h-4 border-2 border-blue-200 border-t-blue-600 rounded-full animate-spin"></div>
                                        </div>
                                    </div>
                                </template>

                                <template #expiredate="{ slotProp }">
                                    <div class="px-2">
                                        <input
                                            v-model="slotProp.expiredate"
                                            type="date"
                                            class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                            :disabled="!isBatchItemSelected(slotProp.id)"
                                            @focus="ensureItemSelected(slotProp)"
                                        />
                                    </div>
                                </template>

                                <template #mfgdate="{ slotProp }">
                                    <div class="px-2">
                                        <input
                                            v-model="slotProp.mfgdate"
                                            type="date"
                                            class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                            :disabled="!isBatchItemSelected(slotProp.id)"
                                            @focus="ensureItemSelected(slotProp)"
                                        />
                                    </div>
                                </template>

                                <template #invstatus="{ slotProp }">
                                    <div class="px-2">
                                        <select
                                            v-model="slotProp.invstatus"
                                            class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                            :disabled="!isBatchItemSelected(slotProp.id)"
                                            @focus="ensureItemSelected(slotProp)"
                                        >
                                            <option value="G">Good</option>
                                            <option value="D">Damaged</option>
                                            <option value="E">Expired</option>
                                            <option value="QF">Quarantine</option>
                                        </select>
                                    </div>
                                </template>

                                <template #row-action="{ slotProp }">
                                    <div class="flex items-center gap-2">
                                        <template v-if="!slotProp.isSubRow">
                                            <button
                                                type="button"
                                                @click="splitBatchRow(slotProp)"
                                                :disabled="isSplitDisabled(slotProp)"
                                                :title="getSplitDisabledReason(slotProp)"
                                                class="px-3 py-1 text-xs font-medium text-white bg-blue-600 rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                            >
                                                Split
                                            </button>
                                            <button
                                                type="button"
                                                @click="autoSplitBatchRow(slotProp)"
                                                :disabled="isAutoSplitDisabled(slotProp)"
                                                :title="getAutoSplitDisabledReason(slotProp)"
                                                class="px-3 py-1 text-xs font-medium text-white bg-green-600 rounded hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                            >
                                                Auto Split
                                            </button>
                                        </template>
                                        <template v-else>
                                            <button
                                                type="button"
                                                @click="removeSplitRow(slotProp)"
                                                class="px-3 py-1 text-xs font-medium text-white bg-red-600 rounded hover:bg-red-700"
                                            >
                                                Remove
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            </CoreTable>
                        </div>

                        <div v-if="batchSelectedItems.length > 0" class="bg-gray-50 px-5 py-3 border-t border-gray-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <span class="w-2 h-2 bg-blue-600 rounded-full mr-2 animate-pulse"></span>
                                    <span class="text-sm font-medium text-gray-700">
                                        {{ batchSelectedItems.length }} item(s) selected
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-6 border-t border-gray-200">
                    <div class="text-sm text-gray-500">
                        <span v-if="batchSelectedItems.length > 0" class="inline-flex items-center">
                            <span class="w-2 h-2 bg-green-500 rounded-full mr-2"></span>
                            Ready to add {{ batchSelectedItems.length }} item(s)
                        </span>
                        <span v-else>Select items to continue</span>
                    </div>
                    <div class="flex gap-3">
                        <BaseButton
                            :disabled="isSaveDisabled || isSavingBatchItems"
                            :loading="isSavingBatchItems"
                            @click="saveBatchItems"
                            color="info"
                            class="px-8 shadow-sm hover:shadow"
                            :class="{ 'opacity-50 cursor-not-allowed': isSaveDisabled || isSavingBatchItems }"
                        >
                            <template v-if="batchSelectedItems.length > 0">
                                <span class="flex items-center">
                                    Add {{ batchSelectedItems.length }} Item(s)
                                    <span class="ml-2 text-lg">→</span>
                                </span>
                            </template>
                            <template v-else>Add Items</template>
                        </BaseButton>
                    </div>
                </div>
            </div>

            <ul
                v-else
                class="mb-5 flex flex-wrap-mb-px text-sm font-medium text-center whitespace-nowrap"
            >
                <li class="mr-2">
                    <Tab
                        label="Header Information"
                        name="header"
                        :active-tab="activeTab"
                        @click.prevent="activeTab = 'header'"
                    />
                </li>
                <li class="mr-2">
                    <Tab
                        label="Item Details"
                        name="items"
                        :active-tab="activeTab"
                        @click.prevent="activeTab = 'items'"
                    />
                </li>
            </ul>

            <!-- Header Information Tab -->
            <div
                v-if="!isInlineLabeling"
                v-show="activeTab === 'header'"
                class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-2"
            >
                <div>
                    <FormField
                        label="Receipt no."
                        :error="!!form.errors.receiptno"
                        :error-messages="form.errors.receiptno"
                    >
                        <FormControl v-model="form.receiptno" disabled />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Supplier"
                        :error="!!form.errors.supname"
                        :error-messages="form.errors.supplier_id"
                    >
                        <FormControl
                            disabled
                            v-model="form.supname"
                            text-by="supname"
                            value-by="id"
                            placeholder="Select Supplier"
                        />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Receipt Date"
                        :error="!!form.errors.receiptdate"
                        :error-messages="form.errors.receiptdate"
                        required
                    >
                        <FormControl
                            disabled
                            v-model="form.receiptdate"
                            type="date"
                        />
                    </FormField>
                </div>

                <div>
                    <FormField
                        label="Reference Number"
                        :error="!!form.errors.referenceno"
                        :error-messages="form.errors.referenceno"
                    >
                        <FormControl disabled v-model="form.referenceno" />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Document Number"
                        :error="!!form.errors.documentno"
                        :error-messages="form.errors.documentno"
                    >
                        <FormControl disabled v-model="form.documentno" />
                    </FormField>
                </div>
                <div>
                    <FormField
                        label="Document Date"
                        :error="!!form.errors.documentdate"
                        :error-messages="form.errors.documentdate"
                    >
                        <FormControl
                            disabled
                            v-model="form.documentdate"
                            type="date"
                        />
                    </FormField>
                </div>

                <div>
                    <FormField
                        label="Status"
                        :error="!!form.errors.status"
                        :error-messages="form.errors.status"
                    >
                        <FormControl
                            :options="statusOptions"
                            v-model="form.status"
                            class="w-32"
                            disabled
                        />
                    </FormField>
                </div>
            </div>

            <!-- Item Details Tab -->
            <div v-if="!isInlineLabeling" v-show="activeTab === 'items'" class="mb-2">
                <CoreTable
                    v-if="form.details.length > 0"
                    :key="`items-table-${form.details.length}-${Date.now()}`"
                    :table-rows="form.details"
                    :table-header="itemTableHeader"
                    table-name="receipt-items"
                    :is-paginated="false"
                    :show-total-row="true"
                    :total-columns="[
                        'qtyreceived',
                        'qtyconfirmed',
                        'total_unitweight',
                    ]"
                    :total-row-label="'Total'"
                    :show-download-csv="false"
                >
                    <template #action="{ slotProp }">
                        <BaseButton
                            :icon="'mdiArrowRightBoldCircleOutline'"
                            size="20"
                            color="text-blue-500"
                            @click="onActiveBatch(slotProp)"
                        />
                    </template>
                </CoreTable>

                <div
                    v-else
                    class="text-center py-8 text-gray-500 border border-dashed rounded-lg cursor-pointer"
                >
                    No items added. Click "Add Items" to add items or paste data
                    here.
                </div>
            </div>
        </CardBox>

        <!-- Batch Tagging Modal -->
        <Modal
            :show="showAddItemModal"
            maxWidth="5xl"
            :closeable="false"
            @close="closeBatchModal"
        >
            <div class="p-6">
                <!-- Modal Header -->
                <h2 class="text-xl font-semibold text-gray-900">
                    Labeling
                </h2>

                <!-- Current Item Information Card -->
                <div class="mt-5">
                    <div
                        class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden"
                    >
                        <!-- Card Header -->
                        <div
                            class="bg-gray-50 px-5 py-3 border-b border-gray-200"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 mr-3"
                                    >
                                        {{
                                            currentBatchItem?.itemcode || "N/A"
                                        }}
                                    </span>
                                    <span
                                        class="text-sm font-medium text-gray-700"
                                        >{{
                                            currentBatchItem?.description ||
                                            "No description"
                                        }}</span
                                    >
                                </div>
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800"
                                >
                                    {{ currentBatchItem?.qtyuom || "EA" }}
                                </span>
                            </div>
                        </div>

                        <!-- Card Body - 2 Column Grid -->
                        <div class="p-5">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <!-- Left Column -->
                                <div class="space-y-4">
                                    <div>
                                        <label
                                            class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1"
                                            >Shelf Life</label
                                        >
                                        <div class="flex items-center">
                                            <span
                                                class="text-lg font-semibold text-gray-900 mr-2"
                                                >{{
                                                    currentBatchItem?.shelflife ||
                                                    "N/A"
                                                }}</span
                                            >
                                            <span
                                                class="text-sm text-gray-600"
                                                >{{
                                                    currentBatchItem?.shelflifeunit ||
                                                    ""
                                                }}</span
                                            >
                                        </div>
                                    </div>

                                    <div>
                                        <label
                                            class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1"
                                            >Batch Strategy</label
                                        >
                                        <span
                                            class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-800"
                                        >
                                            {{
                                                currentBatchItem?.batchfindstrategy ||
                                                "Default"
                                            }}
                                        </span>
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1"
                                            >Batch Unit Qty</label
                                        >
                                        <div class="flex items-center">
                                            <span
                                                class="text-lg font-semibold text-gray-900 mr-2"
                                            >
                                                {{
                                                    currentBatchItem?.unitqtyperbatch ||
                                                    "N/A"
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="space-y-4">
                                    <div>
                                        <label
                                            class="block text-xs font-medium text-gray-500 uppercase tracking-wider mb-1"
                                            >Lot Information</label
                                        >
                                        <div class="space-y-2">
                                            <div class="flex items-center">
                                                <span
                                                    class="text-sm text-gray-700 min-w-[100px]"
                                                    >Format:</span
                                                >
                                                <span
                                                    class="text-sm font-medium text-gray-900"
                                                    >{{
                                                        currentBatchItem?.lotformat ||
                                                        "Standard"
                                                    }}</span
                                                >
                                            </div>
                                            <div class="flex items-center">
                                                <span
                                                    class="text-sm text-gray-700 min-w-[100px]"
                                                    >Date:</span
                                                >
                                                <span
                                                    class="text-sm font-medium text-gray-900"
                                                    >{{
                                                        currentBatchItem?.lotformatdate ||
                                                        "N/A"
                                                    }}</span
                                                >
                                            </div>

                                            <div class="flex items-center">
                                                <span
                                                    class="text-sm text-gray-700 min-w-[100px]"
                                                    >Qty Received:</span
                                                >
                                                <span
                                                    class="text-sm font-medium text-gray-900"
                                                    >{{
                                                        currentBatchItem?.qtyreceived ||
                                                        "N/A"
                                                    }}</span
                                                >
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Batch Items Selection Section -->
                <div class="mb-6 mt-5">
                    <!-- Loading State -->
                    <div v-if="batchLoading" class="w-full py-12">
                        <div class="flex flex-col items-center justify-center">
                            <div
                                class="w-10 h-10 border-4 border-blue-200 border-t-blue-600 rounded-full animate-spin mb-4"
                            ></div>
                            <p class="text-sm text-gray-500">
                                Loading items...
                            </p>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <div
                        v-else
                        class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden flex flex-col max-h-[500px]"
                    >
                        <div class="overflow-y-auto flex-1">
                            <CoreTable
                                :table-rows="filteredBatchItems"
                                :table-header="batchSelectionTableHeader"
                                table-name="active-items-selection"
                                :is-paginated="false"
                                :rows-to-display-on-open="9999"
                                :show-total="false"
                                :show-download-csv="false"
                                :has-sub-rows="true"
                                :is-expanded="true"
                                class="w-full"
                            >
                                <template #qtyreceived="{ slotProp }">
                                    <div class="px-2">
                                        <span v-if="!slotProp.isSubRow" class="text-sm font-medium text-gray-900">
                                            {{ slotProp.qtyreceived ?? 0 }}
                                        </span>
                                    </div>
                                </template>

                                <template #total_unitweight="{ slotProp }">
                                    <div class="px-2">
                                        <span class="text-sm font-medium text-gray-900">
                                            {{ slotProp.total_unitweight ? Number(slotProp.total_unitweight).toFixed(2) : '0.00' }}
                                        </span>
                                    </div>
                                </template>

                                <!-- Batch Qty Input Slot -->
                                <template #batchQty="{ slotProp }">
                                    <div class="px-2">
                                        <input
                                            v-model="slotProp.unitqtyperbatch"
                                            type="number"
                                            :placeholder="isWarehouseCold ? 'Units' : 'Qty'"
                                            class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-gray-100 cursor-not-allowed"
                                            :disabled="
                                                !isBatchItemSelected(
                                                    slotProp.id,
                                                )
                                            "
                                            readonly
                                            @focus="
                                                ensureItemSelected(slotProp)
                                            "
                                            @input="
                                                slotProp.batchQty =
                                                    slotProp.unitqtyperbatch
                                            "
                                        />
                                    </div>
                                </template>

                                <!-- Lot No Input Slot -->
                                <template #lotnoInput="{ slotProp }">
                                    <div class="px-2 relative">
                                        <input
                                            v-model="slotProp.lotno"
                                            type="text"
                                            placeholder="Enter Lot No"
                                            class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                            :disabled="
                                                !isBatchItemSelected(
                                                    slotProp.id,
                                                )
                                            "
                                            @focus="
                                                ensureItemSelected(slotProp)
                                            "
                                            @input="syncLotNo(slotProp)"
                                            @blur="handleLotNoFetch(slotProp)"
                                            @keydown.enter.prevent="handleLotNoFetch(slotProp)"
                                        />
                                        <!-- Loading spinner -->
                                        <div
                                            v-if="slotProp.isFetchingDates"
                                            class="absolute right-2 top-1/2 transform -translate-y-1/2"
                                        >
                                            <div
                                                class="w-4 h-4 border-2 border-blue-200 border-t-blue-600 rounded-full animate-spin"
                                            ></div>
                                        </div>
                                    </div>
                                </template>

                                <!-- Expiry Date Input Slot -->
                                <template #expiredate="{ slotProp }">
                                    <div class="px-2">
                                        <input
                                            v-model="slotProp.expiredate"
                                            type="date"
                                            class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                            :disabled="
                                                !isBatchItemSelected(
                                                    slotProp.id,
                                                )
                                            "
                                            @focus="
                                                ensureItemSelected(slotProp)
                                            "
                                        />
                                    </div>
                                </template>

                                <!-- Mfg Date Input Slot -->
                                <template #mfgdate="{ slotProp }">
                                    <div class="px-2">
                                        <input
                                            v-model="slotProp.mfgdate"
                                            type="date"
                                            class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                            :disabled="
                                                !isBatchItemSelected(
                                                    slotProp.id,
                                                )
                                            "
                                            @focus="
                                                ensureItemSelected(slotProp)
                                            "
                                        />
                                    </div>
                                </template>

                                <!-- Inv Status Input Slot -->
                                <template #invstatus="{ slotProp }">
                                    <div class="px-2">
                                        <select
                                            v-model="slotProp.invstatus"
                                            class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                            :disabled="
                                                !isBatchItemSelected(
                                                    slotProp.id,
                                                )
                                            "
                                            @focus="
                                                ensureItemSelected(slotProp)
                                            "
                                        >
                                            <option value="G">Good</option>
                                            <option value="D">Damaged</option>
                                            <option value="E">Expired</option>
                                            <option value="QF">
                                                Quarantine
                                            </option>
                                        </select>
                                    </div>
                                </template>

                                <!-- Pallet for cold-->
                                <template #palletseries="{ slotProp }">
                                    <div class="px-2 relative">
                                        <div class="flex items-center gap-2">
                                            <input
                                                v-model="slotProp.pallet"
                                                type="text"
                                                class="w-32 px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                                placeholder="Pallet No"
                                            />
                                            <button
                                                @click="
                                                    openPalletModal(slotProp)
                                                "
                                                class="p-1.5 text-gray-500 hover:text-blue-600 focus:outline-none"
                                                title="Search Pallet"
                                            >
                                                <svg
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    class="h-4 w-4"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                                    />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <!-- Row Action Slot -->
                                <template #row-action="{ slotProp }">
                                    <div class="flex items-center gap-2">
                                        <template v-if="!slotProp.isSubRow">
                                            <button
                                                @click="splitBatchRow(slotProp)"
                                                :disabled="isSplitDisabled(slotProp)"
                                                :title="getSplitDisabledReason(slotProp)"
                                                class="px-3 py-1 text-xs font-medium text-white bg-blue-600 rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                            >
                                                Split
                                            </button>
                                            <button
                                                @click="autoSplitBatchRow(slotProp)"
                                                :disabled="isAutoSplitDisabled(slotProp)"
                                                :title="getAutoSplitDisabledReason(slotProp)"
                                                class="px-3 py-1 text-xs font-medium text-white bg-green-600 rounded hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed"
                                            >
                                                Auto Split
                                            </button>
                                        </template>
                                        <template v-else>
                                            <button
                                                @click="removeSplitRow(slotProp)"
                                                class="px-3 py-1 text-xs font-medium text-white bg-red-600 rounded hover:bg-red-700"
                                            >
                                                Remove
                                            </button>
                                        </template>
                                    </div>
                                </template>

                                <!-- Shelf Life slot -->
                                <template #shelfLife="{ slotProp }">
                                    <div class="flex items-center">
                                        <span
                                            class="font-medium text-gray-900 mr-2"
                                            >{{
                                                slotProp.shelfLife || "N/A"
                                            }}</span
                                        >
                                        <span
                                            v-if="slotProp.shelfLife"
                                            class="text-xs px-2 py-1 bg-gray-100 text-gray-600 rounded"
                                        >
                                            Units
                                        </span>
                                    </div>
                                </template>
                            </CoreTable>
                        </div>

                        <!-- Table Footer -->
                        <div
                            v-if="batchSelectedItems.length > 0"
                            class="bg-gray-50 px-5 py-3 border-t border-gray-200"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <span
                                        class="w-2 h-2 bg-blue-600 rounded-full mr-2 animate-pulse"
                                    ></span>
                                    <span
                                        class="text-sm font-medium text-gray-700"
                                    >
                                        {{ batchSelectedItems.length }} item(s)
                                        selected
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div
                    class="flex items-center justify-between pt-6 border-t border-gray-200"
                >
                    <div class="text-sm text-gray-500">
                        <span
                            v-if="batchSelectedItems.length > 0"
                            class="inline-flex items-center"
                        >
                            <span
                                class="w-2 h-2 bg-green-500 rounded-full mr-2"
                            ></span>
                            Ready to add {{ batchSelectedItems.length }} item(s)
                        </span>
                        <span v-else> Select items to continue </span>
                    </div>
                    <div class="flex gap-3">
                        <BaseButton
                            :disabled="isSaveDisabled || isSavingBatchItems"
                            :loading="isSavingBatchItems"
                            @click="saveBatchItems"
                            color="info"
                            class="px-8 shadow-sm hover:shadow"
                            :class="{
                                'opacity-50 cursor-not-allowed': isSaveDisabled || isSavingBatchItems,
                            }"
                        >
                            <template v-if="batchSelectedItems.length > 0">
                                <span class="flex items-center">
                                    Add {{ batchSelectedItems.length }} Item(s)
                                    <span class="ml-2 text-lg">→</span>
                                </span>
                            </template>
                            <template v-else> Add Items </template>
                        </BaseButton>
                    </div>
                </div>
            </div>
        </Modal>
        <!-- Pallet list-->

     <PalletList
        :show="showPalletModal"
        :warehouseId="form.warehouse_id"
        :usedPallets="usedPallets"
        @close="closePalletModal"
        @select="handlePalletSelect"
    />

        <!-- Split Qty Modal -->
        <Modal
            :show="showSplitQtyModal"
            maxWidth="sm"
            @close="showSplitQtyModal = false"
        >
            <div class="p-6">
                <h2 class="text-lg font-medium text-gray-900">
                    Split Batch {{ isWarehouseCold ? 'Quantity' : 'Quantity' }}
                </h2>

                <!-- Current Item Info -->
                <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                    <div class="text-sm text-gray-600">
                        <div class="flex justify-between mb-1">
                            <span>Current Quantity:</span>
                            <span class="font-semibold text-gray-900">
                                {{ rowToSplit?.unitqtyperbatch || 0 }} units
                            </span>
                        </div>
                        <div v-if="isWarehouseCold" class="flex justify-between">
                            <span>Current Total Weight:</span>
                            <span class="font-semibold text-gray-900">
                                {{ rowToSplit?.total_unitweight || 0 }} kg
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span>Unit Weight:</span>
                            <span class="font-semibold text-gray-900">
                                {{ currentBatchItem?.unitweight || 0 }} kg/unit
                            </span>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700">
                        Enter Quantity to Split (units)
                    </label>
                    <input
                        v-model="splitQtyValue"
                        type="number"
                        step="any"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                        placeholder="Enter number of units to split"
                        @keyup.enter="confirmSplitRow"
                    />

                    <!-- Real-time preview of split result -->
                    <div v-if="splitQtyValue && parseFloat(splitQtyValue) > 0" class="mt-3 p-3 bg-blue-50 rounded-lg">
                        <p class="text-xs font-semibold text-blue-800 mb-2">Split Preview:</p>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="text-gray-600">Split quantity:</span>
                            <span class="font-medium text-blue-700">{{ parseFloat(splitQtyValue).toFixed(2) }} units</span>
                        </div>
                        <div v-if="isWarehouseCold" class="flex justify-between text-xs mb-1">
                            <span class="text-gray-600">Split weight:</span>
                            <span class="font-medium text-blue-700">
                                {{ (parseFloat(splitQtyValue) * (currentBatchItem?.unitweight || 0)).toFixed(2) }} kg
                            </span>
                        </div>
                        <div class="flex justify-between text-xs mb-1">
                            <span class="text-gray-600">Remaining quantity:</span>
                            <span class="font-medium text-green-700">
                                {{ ((rowToSplit?.unitqtyperbatch || 0) - parseFloat(splitQtyValue)).toFixed(2) }} units
                            </span>
                        </div>
                        <div v-if="isWarehouseCold" class="flex justify-between text-xs">
                            <span class="text-gray-600">Remaining weight:</span>
                            <span class="font-medium text-green-700">
                                {{ ((rowToSplit?.total_unitweight || 0) - (parseFloat(splitQtyValue) * (currentBatchItem?.unitweight || 0))).toFixed(2) }} kg
                            </span>
                        </div>
                    </div>

                    <div class="mt-2">
                        <p class="text-xs text-gray-500">
                            Maximum split: <strong>{{ (rowToSplit?.unitqtyperbatch || 0) - 1 }} units</strong>
                        </p>
                        <p class="text-xs text-orange-600" v-if="splitQtyValue && parseFloat(splitQtyValue) >= (rowToSplit?.unitqtyperbatch || 0)">
                            ⚠️ Split quantity must be less than available quantity
                        </p>
                        <p class="text-xs text-orange-600" v-else-if="splitQtyValue && parseFloat(splitQtyValue) <= 0">
                            ⚠️ Split quantity must be greater than 0
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <BaseButton
                        @click="showSplitQtyModal = false"
                        color="gray"
                        outline
                    >
                        Cancel
                    </BaseButton>
                    <BaseButton
                        @click="confirmSplitRow"
                        color="info"
                        :disabled="isSplitPreviewInvalid"
                    >
                        Save Split
                    </BaseButton>
                </div>
            </div>
        </Modal>

        <SwalConfirm
            v-model="isConfirmOpen"
            type="warning"
            title="Are you sure?"
            text="Are you sure you want to remove this item?"
            confirmText="Yes, Remove"
            cancelText="Cancel"
            @confirm="onConfirmDelete"
            @cancel="onCancelDelete"
        />
    </WmsLayout>
</template>

<script setup>
import { ref, watch, computed, onMounted, nextTick } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";
import WmsLayout from "@/Layouts/WmsLayout.vue";
import FormControl from "@/Components/FormControl.vue";
import FormField from "@/Components/FormField.vue";
import BaseButton from "@/Components/BaseButton.vue";
import SectionTitleLineWithButton from "@/Components/SectionTitleLineWithButton.vue";
import CardBox from "@/Components/CardBox.vue";
import Tab from "@/Components/Tab.vue";
import CoreTable from "@/Components/CoreTable.vue";
import Modal from "@/Components/Modal.vue";
import { toast } from "vue3-toastify";
import SwalConfirm from "@/Components/SwalConfirm.vue";
import PalletList from "./PalletList.vue"
import axios from "axios";

const props = defineProps({
    action: {
        type: String,
        default: "Manage",
    },
    formdata: {
        type: Object,
        default: null,
    },
    warehouses: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(["triggerTopRightButton"]);
const page = usePage();
const activeTab = ref("header");
const showAddItemModal = ref(false);
const isInlineLabeling = ref(false);
const isSavingBatchItems = ref(false);

const isConfirmOpen = ref(false);
const itemToDelete = ref(null);

// Main form for receipt data
const form = useForm({
    _token: page.props.csrf_token,
    warehouse_id: page.props.auth?.warehouse?.id,
    receiptno: "",
    supplier_id: null,
    poheader_id: null,
    receiptdate: new Date().toISOString().split("T")[0],
    receipttype: "STD",
    referenceno: "",
    documentno: "",
    documentdate: "",
    deliveryno: "",
    trucker: "",
    plateno: "",
    cvno: "",
    driver: "",
    arrivaldate: "",
    unloadingstart: "",
    unloadingfinish: "",
    remarks: "",
    recordsource: "WEB",
    status: "A",
    createdby: page.props.auth?.user?.name || "",
    details: [],
});

// Item table configuration
const itemTableHeader = computed(() => {
    const headers = [
        { label: "#", fieldName: "index", type: "index" },
        { label: "Item Code", fieldName: "itemcode" },
        { label: "Description", fieldName: "description" },
        { label: "UOM", fieldName: "qtyuom" },
        { label: "Qty Received", fieldName: "qtyreceived" },
        {
            label: "Action",
            fieldName: "action",
            type: "slot",
            slotName: "action",
        },
    ];

    // Add Total Weight column for cold warehouses
    if (isWarehouseCold.value) {
        headers.splice(5, 0, {
            label: "Total Weight (kg)",
            fieldName: "total_unitweight",
        });
    }

    return headers;
});

const statusOptions = [
    { text: "Open", value: "O" },
    { text: "Pending", value: "P" },
    { text: "Completed", value: "C" },
    { text: "Cancelled", value: "X" },
];

// Batch Tagging Modal Variables
const batchSelectedItems = ref([]);
const batchLoading = ref(false);
const batchSearchQuery = ref("");
const batchLists = ref([]);
const currentBatchItem = ref(null);
const lastAutoOpenedItemId = ref(null);

// Split Modal State
const showSplitQtyModal = ref(false);
const splitQtyValue = ref(0);
const rowToSplit = ref(null);

// Pallet Modal State
const showPalletModal = ref(false);
const currentPalletRow = ref(null);

// Batch selection table header
const batchSelectionTableHeader = computed(() => {
    const headers = [
        {
            label: "#",
            fieldName: "index",
            type: "index",
        },
        {
            label: "Qty Received",
            fieldName: "qtyreceived",
            type: "slot",
            slotName: "qtyreceived",
        },
        {
            label: "Batch Qty",
            fieldName: "unitqtyperbatch",
            type: "slot",
            slotName: "batchQty",
        },
        {
            label: "Lot No",
            fieldName: "lotno",
            type: "slot",
            slotName: "lotnoInput",
        },
        {
            label: "Expiry Date",
            fieldName: "expiredate",
            type: "slot",
            slotName: "expiredate",
        },
        {
            label: "Mfg Date",
            fieldName: "mfgdate",
            type: "slot",
            slotName: "mfgdate",
        },
        {
            label: "Inv Status",
            fieldName: "invstatus",
            type: "slot",
            slotName: "invstatus",
        },
        {
            label: "Action",
            type: "slot",
            slotName: "row-action",
        },
    ];

    // Add Total Weight column for cold warehouses
    if (isWarehouseCold.value) {
        headers.splice(4, 0, {
            label: "Total Weight",
            fieldName: "total_unitweight",
            type: "slot",
            slotName: "total_unitweight",
        });
        headers.splice(8, 0, {
            label: "Pallet",
            fieldName: "palletseries",
            type: "slot",
            slotName: "palletseries",
        });
    }

    return headers;
});

// Get current warehouse to check warehouse type
const currentWarehouseObj = computed(() => page.props.auth?.warehouse || {});
const isWarehouseCold = computed(() => {
    return currentWarehouseObj.value?.warehouse_type === "cold";

});



// Check if split should be disabled for cold warehouse
const isSplitDisabled = (row) => {
    if (!isWarehouseCold.value) return false;

    const unitWeight = parseFloat(currentBatchItem.value?.unitweight) || 0;
    const totalWeight = parseFloat(row.total_unitweight) || 0;

    if (unitWeight <= 0) return true;
    if (totalWeight <= unitWeight) return true;

    return false;
};

const getParentBatchRow = (row) => {
    if (!row) return null;
    if (row.isSubRow && row.parentItem) return row.parentItem;
    return row;
};

const getBatchAggregate = (parentRow) => {
    const parent = getParentBatchRow(parentRow);
    if (!parent) {
        return { totalUnits: 0, totalWeight: 0 };
    }

    const subRows = Array.isArray(parent.subRows) ? parent.subRows : [];

    const totalUnits =
        (parseFloat(parent.unitqtyperbatch) || 0) +
        subRows.reduce((sum, s) => sum + (parseFloat(s.unitqtyperbatch) || 0), 0);

    const totalWeight =
        (parseFloat(parent.total_unitweight) || 0) +
        subRows.reduce((sum, s) => sum + (parseFloat(s.total_unitweight) || 0), 0);

    return { totalUnits, totalWeight };
};

const isAutoSplitDisabled = (row) => {
    if (!isWarehouseCold.value) return false;

    const unitWeight = parseFloat(currentBatchItem.value?.unitweight) || 0;
    const { totalWeight } = getBatchAggregate(row);

    if (unitWeight <= 0) return true;
    if (totalWeight <= unitWeight) return true;

    return false;
};

const getAutoSplitDisabledReason = (row) => {
    if (!isWarehouseCold.value) return '';

    const unitWeight = parseFloat(currentBatchItem.value?.unitweight) || 0;
    const { totalWeight } = getBatchAggregate(row);

    if (unitWeight <= 0) {
        return 'Unit weight not configured';
    }
    if (totalWeight <= unitWeight) {
        return 'Cannot split: Total weight must be greater than unit weight';
    }
    return '';
};

// Get reason why split is disabled for tooltip
const getSplitDisabledReason = (row) => {
    if (!isWarehouseCold.value) return '';

    const unitWeight = parseFloat(currentBatchItem.value?.unitweight) || 0;
    const totalWeight = parseFloat(row.total_unitweight) || 0;

    if (unitWeight <= 0) {
        return 'Unit weight not configured';
    }
    if (totalWeight <= unitWeight) {
        return 'Cannot split: Total weight must be greater than unit weight';
    }
    return '';
};

// Check if split preview is invalid
const isSplitPreviewInvalid = computed(() => {
    if (!rowToSplit.value) return true;

    const splitValue = parseFloat(splitQtyValue.value) || 0;

    if (splitValue <= 0) return true;
    if (splitValue >= (rowToSplit.value.unitqtyperbatch || 0)) return true;

    return false;
});

// Pallet functions
const handlePalletSelect = (pallet) => {
    if (currentPalletRow.value) {
        currentPalletRow.value.pallet = pallet.pallet_series_code;
        currentPalletRow.value.pallet_data = {
            id: pallet.id,
            pallet_series_code: pallet.pallet_series_code,
            description: pallet.description,
            location_type: pallet.location_type,
            capacity: pallet.capacity,
            pallet_type: pallet.pallet_type
        };
        toast.success(`Selected pallet: ${pallet.pallet_series_code}`);
        closePalletModal();
    }
};

// Get list of already used pallets
const usedPallets = computed(() => {
    return batchLists.value
        .filter(r => r.pallet && r.id !== currentPalletRow.value?.id)
        .map(r => r.pallet);
});

const openPalletModal = (row) => {
    currentPalletRow.value = row;
    showPalletModal.value = true;
};

const closePalletModal = () => {
    showPalletModal.value = false;
    currentPalletRow.value = null;
};

// Watch for formdata changes to populate form
watch(
    () => props.formdata,
    (val) => {
        if (val) {
            const header = val.Header || val;
            const details = val.Details || val.details || [];
            form.receiptno = header.receiptno ?? "";
            form.warehouse_id = header.warehouse_id ?? (page.props.auth?.warehouse?.id);
            form.supname = header.supname ?? "";
            form.poheader_id = header.poheader_id ?? null;
            form.receiptdate = header.receiptdate?.split("T")[0] ?? new Date().toISOString().split("T")[0];
            form.receipttype = header.receipttype ?? "STD";
            form.referenceno = header.referenceno ?? "";
            form.documentno = header.documentno ?? "";
            form.documentdate = header.documentdate?.split("T")[0] ?? "";
            form.deliveryno = header.deliveryno ?? "";
            form.trucker = header.trucker ?? "";
            form.plateno = header.plateno ?? "";
            form.cvno = header.cvno ?? "";
            form.driver = header.driver ?? "";
            form.arrivaldate = header.arrivaldate ?? "";
            form.unloadingstart = header.unloadingstart ?? "";
            form.unloadingfinish = header.unloadingfinish ?? "";
            form.remarks = header.remarks ?? "";
            form.status = header.status ?? "A";

            if (Array.isArray(details)) {
                form.details = details.map((detail) => ({
                    id: detail.id || `detail-${detail.itemmaster_id}-${Date.now()}`,
                    itemmaster_id: detail.itemmaster_id,
                    itemcode: detail.itemcode ?? detail.itemMaster?.itemcode ?? "",
                    shelflifeunit: detail.shelflifeunit ?? "",
                    shelflife: detail.shelflife ?? null,
                    description: detail.description ?? detail.itemMaster?.description ?? "",
                    qtyreceived: parseFloat(detail.qtyreceived) || 0,
                    qtyuom: detail.qtyuom ?? "",
                    qtyconfirmed: parseFloat(detail.qtyconfirmed) || 0,
                    podetail_id: detail.podetail_id || null,
                    lotno: detail.lotno || "",
                    expiredate: detail.expiredate || "",
                    mfgdate: detail.mfgdate || "",
                    invstatus: detail.invstatus || "GOOD",
                    handlingunit: detail.handlingunit || "",
                    lotfordate: detail.lotfordate || null,
                    batchfindstrategy: detail.batchfindstrategy || "",
                    lotformat: detail.lotformat || "",
                    lotformatdate: detail.lotformatdate || null,
                    unitqtyperbatch: parseFloat(detail.unitqtyperbatch) || 0,
                    unitweight: detail.unitweight ?? "",
                    total_unitweight: detail.total_unitweight || 0,
                }));
            }

            const autoOpenId = header?.__openItemId ?? null;
            if (autoOpenId && lastAutoOpenedItemId.value !== autoOpenId) {
                const target = form.details.find((d) => String(d.id) === String(autoOpenId));
                if (target) {
                    lastAutoOpenedItemId.value = autoOpenId;
                    nextTick(() => {
                        if (!isWarehouseCold.value) {
                            isInlineLabeling.value = true;
                        }
                        onActiveBatch(target);
                    });
                }
            }
        } else if (props.action === "Add") {
            form.reset();
            form.warehouse_id = page.props.auth?.warehouse?.id;
            form.receiptdate = new Date().toISOString().split("T")[0];
            form.receipttype = "STD";
            form.status = "A";
            form.createdby = page.props.auth?.user?.name || "";
            form.details = [];
        }
    },
    { immediate: true },
);

const handleSubmit = () => {
    // Your submit logic here
};

const onActiveBatch = (item) => {
    currentBatchItem.value = item;
    if (!isInlineLabeling.value) {
        showAddItemModal.value = true;
    }
    fetchBatchActiveItems();
};

const closeBatchModal = () => {
    const shouldGoBackToList = isInlineLabeling.value || !!lastAutoOpenedItemId.value;
    showAddItemModal.value = false;
    isInlineLabeling.value = false;
    batchSelectedItems.value = [];
    batchLists.value = [];
    batchSearchQuery.value = "";
    currentBatchItem.value = null;
    rowToSplit.value = null;
    splitQtyValue.value = 0;
    showSplitQtyModal.value = false;
    if (shouldGoBackToList) {
        emit("triggerTopRightButton", "Lists");
    }
};

const isBatchItemSelected = () => {
    return true;
};

const findBatchRowById = (id) => {
    if (!id) return null;
    for (const row of batchLists.value) {
        if (String(row.id) === String(id)) return row;
        if (Array.isArray(row.subRows) && row.subRows.length > 0) {
            const found = row.subRows.find((s) => String(s.id) === String(id));
            if (found) return found;
        }
    }
    return null;
};

const syncLotNo = (row) => {
    const targetRow = findBatchRowById(row?.id);
    if (!targetRow) return;
    targetRow.lotno = row?.lotno ?? "";
};

const handleLotNoFetch = (row) => {
    syncLotNo(row);
    fetchItemDates(row);
};

const findParentRowBySubId = (subId) => {
    if (!subId) return null;
    for (const row of batchLists.value) {
        if (Array.isArray(row.subRows) && row.subRows.some((s) => String(s.id) === String(subId))) {
            return row;
        }
    }
    return null;
};

const fetchItemDates = async (row) => {
    if (!row.lotno) {
        toast.warning("Please enter a Lot No first");
        return;
    }

    try {
        const targetRow = findBatchRowById(row.id) || row;
        row.isFetchingDates = true;
        targetRow.isFetchingDates = true;
        const response = await axios.get(
            route("wms.inbound.labeling.get-item-dates"),
            {
                params: {
                    lotno: row.lotno.trim(),
                    itemcode: row.itemcode,
                },
            },
        );

        const normalizeDateToYMD = (value) => {
            if (!value) return "";
            const s = String(value).trim();
            if (!s) return "";
            if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
            if (/^\d{4}\/\d{2}\/\d{2}$/.test(s)) return s.replaceAll("/", "-");
            if (/^\d{8}$/.test(s)) {
                const yearFirst = Number(s.slice(0, 4));
                const yearLast = Number(s.slice(4, 8));

                let yyyy = "";
                let mm = "";
                let dd = "";

                if (yearFirst >= 1900 && yearFirst <= 2100) {
                    yyyy = s.slice(0, 4);
                    mm = s.slice(4, 6);
                    dd = s.slice(6, 8);
                } else if (yearLast >= 1900 && yearLast <= 2100) {
                    yyyy = s.slice(4, 8);
                    mm = s.slice(0, 2);
                    dd = s.slice(2, 4);
                } else {
                    yyyy = s.slice(0, 4);
                    mm = s.slice(4, 6);
                    dd = s.slice(6, 8);
                }

                const ymd = `${yyyy}-${mm}-${dd}`;
                const d = new Date(ymd);
                if (Number.isNaN(d.getTime())) return "";
                return ymd;
            }
            if (/^\d{2}\/\d{2}\/\d{4}$/.test(s)) {
                const [mm, dd, yyyy] = s.split("/");
                return `${yyyy}-${mm.padStart(2, "0")}-${dd.padStart(2, "0")}`;
            }
            if (/^\d{2}-\d{2}-\d{4}$/.test(s)) {
                const [mm, dd, yyyy] = s.split("-");
                return `${yyyy}-${mm.padStart(2, "0")}-${dd.padStart(2, "0")}`;
            }
            const d = new Date(s);
            if (Number.isNaN(d.getTime())) return "";
            return d.toISOString().split("T")[0];
        };

        const data = response.data;
        if (data.ExpiryDate || data.ManufacturingDate) {
            if (data.ExpiryDate) {
                const expiry = normalizeDateToYMD(data.ExpiryDate);
                if (expiry) {
                    row.expiredate = expiry;
                    targetRow.expiredate = expiry;
                }
            }
            if (data.ManufacturingDate) {
                const mfg = normalizeDateToYMD(data.ManufacturingDate);
                if (mfg) {
                    row.mfgdate = mfg;
                    targetRow.mfgdate = mfg;
                }
            }
            toast.success("Lotnumber fetch successfully");
        } else if (data.message) {
            toast.info(data.message);
        } else {
            toast.info("No date information found for this Lot No");
        }
    } catch (error) {
        console.error("Error fetching dates:", error);
        toast.error("Error fetching dates");
    } finally {
        const targetRow = findBatchRowById(row.id) || row;
        row.isFetchingDates = false;
        targetRow.isFetchingDates = false;
    }
};

const fetchBatchActiveItems = async () => {
    batchLoading.value = true;
    try {
        const item = currentBatchItem.value;
        const qtyReceived = parseFloat(item.qtyreceived) || 0;

        const singleRow = {
            id: `batch-gen-${item.id}-0-${Date.now()}`,
            itemmaster_id: item.itemmaster_id || item.id,
            itemcode: item.itemcode,
            description: item.description,
            eachuom: item.qtyuom || "EA",
            shelfLife: item.shelflife || "N/A",
            qtyreceived: qtyReceived,
            unitqtyperbatch: qtyReceived,
            lotno: "",
            batchQty: qtyReceived,
            expiredate: "",
            mfgdate: "",
            invstatus: "G",
            isPrimary: true,
            total_unitweight: item.total_unitweight || 0,
            subRows: []
        };
        batchLists.value = [singleRow];
        rebuildBatchSelectedItems();
    } catch (error) {
        console.error("Error generating batch items:", error);
        batchLists.value = [];
        batchSelectedItems.value = [];
    } finally {
        batchLoading.value = false;
    }
};

const filteredBatchItems = computed(() => {
    if (!batchSearchQuery.value.trim()) return batchLists.value;
    const query = batchSearchQuery.value.toLowerCase();
    return batchLists.value.filter(
        (item) =>
            item.qtyreceived.toString().toLowerCase().includes(query) ||
            item.description.toLowerCase().includes(query),
    );
});

const isSaveDisabled = computed(() => {
    if (batchSelectedItems.value.length === 0) return true;
    if (batchLoading.value) return true;
    if (isSavingBatchItems.value) return true;
    return batchSelectedItems.value.some((item) => item.isFetchingDates);
});

// Auto Split logic for both normal and cold warehouses
const autoSplitBatchRow = (primaryRow) => {
    if (!primaryRow) return;

    const targetPrimaryRow = findBatchRowById(primaryRow.id) || primaryRow;

    if (isAutoSplitDisabled(targetPrimaryRow)) {
        toast.warning(getAutoSplitDisabledReason(targetPrimaryRow));
        return;
    }

    const parentRow = findBatchRowById(getParentBatchRow(targetPrimaryRow)?.id) || getParentBatchRow(targetPrimaryRow);
    if (!parentRow?.lotno) {
        toast.info("Please enter Lot No before auto splitting");
        return;
    }

    if (isWarehouseCold.value) {
        // Cold warehouse logic - split based on weight
        const { totalWeight } = getBatchAggregate(parentRow);
        const unitWeight = parseFloat(currentBatchItem.value?.unitweight) || 0;
        const batchUnitQty = parseFloat(currentBatchItem.value?.unitqtyperbatch) || 0;

        if (unitWeight <= 0) {
            toast.error("Unit weight not configured for this item");
            return;
        }

        if (batchUnitQty <= 0) {
            toast.error("Batch unit quantity not configured");
            return;
        }

        // Calculate number of units based on total weight and unit weight
        const totalUnits = totalWeight / unitWeight;
        const standardBatchUnits = batchUnitQty;

        if (totalUnits <= 0) {
            toast.error("Invalid total weight");
            return;
        }

        const numFullBatches = Math.floor(totalUnits / standardBatchUnits);
        const remainderUnits = totalUnits % standardBatchUnits;

        parentRow.subRows = [];

        if (numFullBatches < 1) {
            const batchWeight = totalUnits * unitWeight;
            parentRow.unitqtyperbatch = totalUnits;
            parentRow.batchQty = totalUnits;
            parentRow.total_unitweight = batchWeight;
        } else {
            let rowsToCreate = numFullBatches;
            let primaryRowUnits = remainderUnits;
            let primaryRowWeight = remainderUnits * unitWeight;

            if (remainderUnits === 0) {
                primaryRowUnits = standardBatchUnits;
                primaryRowWeight = standardBatchUnits * unitWeight;
                rowsToCreate = numFullBatches - 1;
            }

            parentRow.unitqtyperbatch = primaryRowUnits;
            parentRow.batchQty = primaryRowUnits;
            parentRow.total_unitweight = primaryRowWeight;

            for (let i = 0; i < rowsToCreate; i++) {
                const batchWeight = standardBatchUnits * unitWeight;
                const { subRows, isFetchingDates, ...baseParentRow } = parentRow;
                const newRow = {
                    ...baseParentRow,
                    id: `batch-split-${parentRow.itemmaster_id}-${Date.now()}-${i}`,
                    isPrimary: false,
                    unitqtyperbatch: standardBatchUnits,
                    batchQty: standardBatchUnits,
                    total_unitweight: batchWeight,
                    lotno: parentRow.lotno,
                    qtyreceived: parentRow.qtyreceived,
                    pallet: parentRow.pallet || null,
                    pallet_data: parentRow.pallet_data || null,
                    isFetchingDates: false,
                    subRows: []
                };
                parentRow.subRows.push(newRow);
            }
        }

        batchLists.value = [...batchLists.value];
        rebuildBatchSelectedItems();
        toast.success(`Split into ${batchSelectedItems.value.length} batch(es) based on weight`);

    } else {
        // Normal warehouse logic - split based on quantity
        const { totalUnits: totalQty } = getBatchAggregate(parentRow);
        const standardBatchQty = parseFloat(currentBatchItem.value?.unitqtyperbatch) || 0;

        if (standardBatchQty <= 0) {
            toast.warning("Batch Unit Qty is 0. Cannot auto-split.");
            return;
        }

        const numFullBatches = Math.floor(totalQty / standardBatchQty);
        const remainder = totalQty % standardBatchQty;

        parentRow.subRows = [];

        if (numFullBatches < 1) {
            parentRow.unitqtyperbatch = totalQty;
            parentRow.batchQty = totalQty;
        } else {
            let rowsToCreate = numFullBatches;
            let primaryRowQty = remainder;

            if (remainder === 0) {
                primaryRowQty = standardBatchQty;
                rowsToCreate = numFullBatches - 1;
            }

            parentRow.unitqtyperbatch = primaryRowQty;
            parentRow.batchQty = primaryRowQty;

            for (let i = 0; i < rowsToCreate; i++) {
                const { subRows, isFetchingDates, ...baseParentRow } = parentRow;
                const newRow = {
                    ...baseParentRow,
                    id: `batch-split-${parentRow.itemmaster_id}-${Date.now()}-${i}`,
                    isPrimary: false,
                    unitqtyperbatch: standardBatchQty,
                    batchQty: standardBatchQty,
                    lotno: parentRow.lotno,
                    qtyreceived: totalQty,
                    pallet: parentRow.pallet || null,
                    pallet_data: parentRow.pallet_data || null,
                    isFetchingDates: false,
                    subRows: []
                };
                parentRow.subRows.push(newRow);
            }
        }

        batchLists.value = [...batchLists.value];
        rebuildBatchSelectedItems();
        toast.success(`Split into ${batchSelectedItems.value.length} batch(es)`);
    }
};

const splitBatchRow = (primaryRow) => {
    if (!primaryRow) return;

    const targetPrimaryRow = findBatchRowById(primaryRow.id) || primaryRow;

    if (isSplitDisabled(targetPrimaryRow)) {
        toast.warning(getSplitDisabledReason(targetPrimaryRow));
        return;
    }

    if (!targetPrimaryRow.lotno) {
        toast.info("Please enter Lot No before splitting");
        return;
    }

    rowToSplit.value = targetPrimaryRow;

    // Set default split value to half of current quantity
    const defaultSplit = (parseFloat(targetPrimaryRow.unitqtyperbatch) || 0) / 2;
    splitQtyValue.value = Math.floor(defaultSplit);

    showSplitQtyModal.value = true;
};

const confirmSplitRow = () => {
    if (!rowToSplit.value) return;

    const splitUnits = parseFloat(splitQtyValue.value) || 0;
    const currentPrimaryUnits = parseFloat(rowToSplit.value.unitqtyperbatch) || 0;

    if (splitUnits <= 0) {
        toast.error("Please enter a valid split quantity");
        return;
    }

    if (splitUnits >= currentPrimaryUnits) {
        toast.error("Split quantity cannot be equal or greater than available batch quantity");
        return;
    }

    const remainingUnits = currentPrimaryUnits - splitUnits;

    // Update Primary Row (remaining)
    rowToSplit.value.unitqtyperbatch = remainingUnits;
    rowToSplit.value.batchQty = remainingUnits;

    // Update total weight for cold warehouse
    if (isWarehouseCold.value) {
        const unitWeight = parseFloat(currentBatchItem.value?.unitweight) || 0;
        rowToSplit.value.total_unitweight = remainingUnits * unitWeight;
    }

    const { subRows, isFetchingDates, ...baseRow } = rowToSplit.value;
    const newRow = {
        ...baseRow,
        id: `batch-split-${rowToSplit.value.itemmaster_id}-${Date.now()}-${Math.floor(Math.random() * 1000)}`,
        isPrimary: false,
        unitqtyperbatch: splitUnits,
        batchQty: splitUnits,
        lotno: rowToSplit.value.lotno,
        qtyreceived: rowToSplit.value.qtyreceived,
        pallet: rowToSplit.value.pallet || null,
        pallet_data: rowToSplit.value.pallet_data || null,
        isFetchingDates: false,
        subRows: []
    };

    // Update total weight for new row in cold warehouse
    if (isWarehouseCold.value) {
        const unitWeight = parseFloat(currentBatchItem.value?.unitweight) || 0;
        newRow.total_unitweight = splitUnits * unitWeight;
    }

    if (!Array.isArray(rowToSplit.value.subRows)) {
        rowToSplit.value.subRows = [];
    }
    rowToSplit.value.subRows.push(newRow);

    // Show detailed toast message
    if (isWarehouseCold.value) {
        const unitWeight = parseFloat(currentBatchItem.value?.unitweight) || 0;
        const splitWeight = splitUnits * unitWeight;
        const remainingWeight = remainingUnits * unitWeight;

        toast.success(
            `Split successful!\n` +
            `Split: ${splitUnits} units (${splitWeight.toFixed(2)} kg)\n` +
            `Remaining: ${remainingUnits} units (${remainingWeight.toFixed(2)} kg)`,
            { autoClose: 5000 }
        );
    } else {
        toast.success(
            `Split successful!\n` +
            `Split: ${splitUnits} units\n` +
            `Remaining: ${remainingUnits} units`,
            { autoClose: 5000 }
        );
    }

    batchLists.value = [...batchLists.value];
    rebuildBatchSelectedItems();

    showSplitQtyModal.value = false;
    rowToSplit.value = null;
    splitQtyValue.value = 0;
};

const removeSplitRow = (rowToRemove) => {
    if (!rowToRemove) return;

    const parent = findParentRowBySubId(rowToRemove.id) || getParentBatchRow(rowToRemove);
    if (!parent || String(parent.id) === String(rowToRemove.id)) return;

    const removedQty = parseFloat(rowToRemove.unitqtyperbatch) || 0;
    const removedWeight = parseFloat(rowToRemove.total_unitweight) || 0;

    const currentParentQty = parseFloat(parent.unitqtyperbatch) || 0;
    parent.unitqtyperbatch = currentParentQty + removedQty;
    parent.batchQty = parent.unitqtyperbatch;

    if (isWarehouseCold.value) {
        const currentParentWeight = parseFloat(parent.total_unitweight) || 0;
        parent.total_unitweight = currentParentWeight + removedWeight;
    }

    parent.subRows = Array.isArray(parent.subRows)
        ? parent.subRows.filter((r) => r.id !== rowToRemove.id)
        : [];

    batchLists.value = [...batchLists.value];
    rebuildBatchSelectedItems();
};

const ensureItemSelected = () => {};

function rebuildBatchSelectedItems() {
    const flattened = [];
    batchLists.value.forEach((row) => {
        flattened.push(row);
        if (Array.isArray(row.subRows) && row.subRows.length > 0) {
            row.subRows.forEach((s) => flattened.push(s));
        }
    });
    batchSelectedItems.value = flattened;
}

const saveBatchItems = async () => {
    if (batchSelectedItems.value.length === 0) {
        toast.error("No items to save");
        return;
    }

    if (isSavingBatchItems.value) return;

    try {
        isSavingBatchItems.value = true;

        const needsDates = batchSelectedItems.value.filter(
            (item) => item?.lotno && !item?.expiredate && !item?.mfgdate,
        );
        if (needsDates.length > 0) {
            await Promise.all(needsDates.map((row) => fetchItemDates(row)));
        }

        const batchItemsToSave = batchSelectedItems.value.map((item) => ({
            itemmaster_id: item.itemmaster_id,
            itemcode: item.itemcode,
            qtyreceived: item.qtyreceived || 0,
            qtyconfirmed: item.batchQty || item.unitqtyperbatch || 0,
            qtyuom: item.eachuom || "EA",
            lotno: item.lotno || "",
            expiredate: item.expiredate || null,
            mfgdate: item.mfgdate || null,
            invstatus: item.invstatus || "G",
            handlingunit: item.handlingunit || "",
            unitqtyperbatch: item.unitqtyperbatch || 0,
            total_unitweight: item.total_unitweight || 0,
            pallet: item.pallet || null,
            pallet_id: item.pallet_data?.id || 0,
            shelflife: currentBatchItem.value?.shelflife || null,
            shelflifeunit: currentBatchItem.value?.shelflifeunit || null,
            batchfindstrategy: currentBatchItem.value?.batchfindstrategy || "",
            lotformat: currentBatchItem.value?.lotformat || "",
            lotformatdate: currentBatchItem.value?.lotformatdate || null,
        }));

        const payload = {
            receipt_detail_id: currentBatchItem.value?.id,
            receiptno: form.receiptno,
            receiptdate: form.receiptdate,
            warehouse_id: page.props.auth?.warehouse?.id,
            items: batchItemsToSave,
            createdby: page.props.auth?.user?.name || "",
        };

        const response = await axios.post(
            route("wms.inbound.labeling.save-batch"),
            payload,
        );

        if (response.data.success) {
            toast.success(response.data.message || `Successfully saved ${response.data.total_items} batch item(s)`);
            closeBatchModal();
            await refreshFormDetails();
            emit("triggerTopRightButton", "Lists");
        } else {
            toast.error(response.data.message || "Failed to save batch items");
        }
    } catch (error) {
        console.error("Error saving batch items:", error);
        toast.error("Error saving batch items");
    } finally {
        isSavingBatchItems.value = false;
    }
};

const refreshFormDetails = async () => {
    try {
        if (!form.receiptno) return;

        const response = await axios.get(
            route("wms.inbound.labeling.getReceiptDetails", {
                receiptno: form.receiptno,
            }),
        );

        if (response.data.success && response.data.receipt) {
            const details = response.data.receipt.details || [];
            form.details = details.map((detail) => ({
                id: detail.id,
                itemmaster_id: detail.itemmaster_id,
                itemcode: detail.itemcode,
                shelflifeunit: detail.shelflifeunit || "",
                shelflife: detail.shelflife || null,
                description: detail.description || "",
                qtyreceived: parseFloat(detail.qtyreceived) || 0,
                qtyuom: detail.qtyuom || "",
                qtyconfirmed: parseFloat(detail.qtyconfirmed) || 0,
                podetail_id: detail.podetail_id || null,
                lotno: detail.lotno || "",
                expiredate: detail.expiredate || "",
                mfgdate: detail.mfgdate || "",
                invstatus: detail.invstatus || "G",
                handlingunit: detail.handlingunit || "",
                lotfordate: detail.lotfordate || null,
                batchfindstrategy: detail.batchfindstrategy || "",
                lotformat: detail.lotformat || "",
                lotformatdate: detail.lotformatdate || null,
                unitqtyperbatch: parseFloat(detail.unitqtyperbatch) || 0,
                total_unitweight: detail.total_unitweight || 0,
                remaining_qty: parseFloat(detail.qtyreceived) - parseFloat(detail.qtyconfirmed) || 0,
            }));

            if (details.length === 0) {
                form.details = [];
            } else {
                toast.info(`Refreshed. ${details.length} item(s) remaining for batch tagging.`);
            }
        }
    } catch (error) {
        toast.error("Failed to refresh receipt details");
    }
};

onMounted(() => {
    // Initialization if needed
});
</script>

<style scoped>
.card {
    border: 1px solid #e5e7eb;
    border-radius: 0.5rem;
    background-color: #ffffff;
    transition: all 0.2s ease;
}

.card:hover {
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
}
</style>
