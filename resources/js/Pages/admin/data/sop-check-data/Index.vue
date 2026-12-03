<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            Data Pengecekan SOP
        </h1>
    </div>
    <div
        class="w-full overflow-hidden bg-white border rounded-sm shadow-lg border-slate-200"
        :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
    >
        <header class="flex flex-wrap items-center justify-between gap-3 px-4 py-6">
            <h2 class="font-semibold text-slate-800">
                Data Pengecekan SOP
                <span class="text-slate-400 !font-medium ml"
                    >({{ pagination.total }})</span
                >
            </h2>
            <div class="flex gap-2">
                <VFilter
                    @search="searchHandle"
                    @apply="applyFilter"
                    @clear="clearFilter"
                    :additional="additional"
                />
                <VButton
                    label="Generate Excel"
                    type="primary"
                    @click="generateExcel"
                    class="mt-auto"
                />
            </div>
        </header>

        <VDataTable :heads="heads" :isLoading="isLoading">
            <tr v-if="isLoading">
                <td
                    class="h-[100%] overflow-hidden my-2"
                    :colspan="heads.length"
                >
                    <VLoading />
                </td>
            </tr>
            <tr v-else-if="query.length === 0 && !isLoading">
                <td class="my-2 overflow-hidden" :colspan="heads.length">
                    <div class="flex flex-col items-center w-full my-32">
                        <VEmpty />
                        <div
                            class="text-xl font-medium mt-9 text-slate-500 md:text-xl"
                        >
                            Result not found.
                        </div>
                    </div>
                </td>
            </tr>
            <tr
                class="align-top"
                v-for="(data, index) in query"
                :key="index"
                v-else
            >
                <td class="h-16 px-4 whitespace-nowrap">{{ index + 1 }}</td>

                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.delivery_number }}
                </td>

                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.driver.name }} <br />
                    {{ data.assistant.name }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.driver.type }} <br />
                    {{ data.assistant.type }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    <!-- tempat loading -->
                    <strong> Loading {{ data.driver.loading.location }}</strong>
                    <br />
                    <!-- loading uniform driver -->
                    <div v-if="data.driver.loading.uniform_driver != null">
                        <p
                            :class="
                                data.driver.loading.uniform_driver?.answer ===
                                true
                                    ? 'text-teal-600'
                                    : ' text-rose-600'
                            "
                        >
                            • Driver :
                            {{
                                data.driver.loading.uniform_driver?.answer ===
                                true
                                    ? "Good"
                                    : "Not Good"
                            }}
                            <br />
                        </p>

                        <div
                            class="pl-3"
                            v-if="
                                data.driver.loading.uniform_driver.answer !=
                                true
                            "
                            v-for="(value, index) in data.driver.loading
                                .uniform_driver?.answerFalseValue"
                            :key="index"
                        >
                            ◦ {{ value }}
                        </div>
                    </div>
                    <div v-else>• Belum Ada Pengecekan SOP Loading <br /></div>
                    <!-- Loading Unfirom assistant -->
                    <div v-if="data.assistant.loading.uniform_driver != null">
                        <p
                            :class="
                                data.assistant.loading.uniform_driver
                                    ?.answer === true
                                    ? 'text-teal-600'
                                    : ' text-rose-600'
                            "
                        >
                            • Asisten Driver :
                            {{
                                data.assistant.loading.uniform_driver
                                    ?.answer === true
                                    ? "Good"
                                    : "Not Good"
                            }}
                            <br />
                        </p>

                        <div
                            class="pl-3"
                            v-if="
                                data.assistant.loading.uniform_driver.answer !=
                                true
                            "
                            v-for="(value, index) in data.assistant.loading
                                .uniform_driver?.answerFalseValue"
                            :key="index"
                        >
                            ◦ {{ value }}
                        </div>
                    </div>

                    <!-- tempat unloading0 -->
                    <template
                        v-if="data.driver.unloading0?.location?.length > 0"
                    >
                        <strong>
                            Unloading
                            {{ data.driver.unloading0.location }}</strong
                        >
                        <br />
                        <!-- unloading0 uniform driver -->
                        <div
                            v-if="data.driver.unloading0.uniform_driver != null"
                        >
                            <p
                                :class="
                                    data.driver.unloading0.uniform_driver
                                        ?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Driver :
                                {{
                                    data.driver.unloading0.uniform_driver
                                        ?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.driver.unloading0.uniform_driver
                                        .answer != true
                                "
                                v-for="(value, index) in data.driver.unloading0
                                    .uniform_driver?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                        <div v-else>
                            • Belum Ada Pengecekan SOP Unloading <br />
                        </div>
                        <!-- unloading0 Unfirom assistant -->
                        <div
                            v-if="
                                data.assistant.unloading0.uniform_driver != null
                            "
                        >
                            <p
                                :class="
                                    data.assistant.unloading0.uniform_driver
                                        ?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Asisten Driver :
                                {{
                                    data.assistant.unloading0.uniform_driver
                                        ?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.assistant.unloading0.uniform_driver
                                        .answer != true
                                "
                                v-for="(value, index) in data.assistant
                                    .unloading0.uniform_driver
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                    </template>
                    <!-- v if data.driver.unloading0.location itu berisi array [] kosongnan -->

                    <template v-else>
                        Belum Ada Pengecekan SOP Unloading <br />
                    </template>

                    <!-- tempat unloading2 -->
                    <template
                        v-if="data.driver.unloading1?.location?.length > 0"
                    >
                        <strong>
                            Unloading
                            {{ data.driver.unloading1.location }}</strong
                        >
                        <br />
                        <!-- unloading1 uniform driver -->
                        <div
                            v-if="data.driver.unloading1.uniform_driver != null"
                        >
                            <p
                                :class="
                                    data.driver.unloading1.uniform_driver
                                        ?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Driver :
                                {{
                                    data.driver.unloading1.uniform_driver
                                        ?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.driver.unloading1.uniform_driver
                                        .answer != true
                                "
                                v-for="(value, index) in data.driver.unloading1
                                    .uniform_driver?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                        <!-- unloading1 Unfirom assistant -->
                        <div
                            v-if="
                                data.assistant.unloading1.uniform_driver != null
                            "
                        >
                            <p
                                :class="
                                    data.assistant.unloading1.uniform_driver
                                        ?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Asisten Driver :
                                {{
                                    data.assistant.unloading1.uniform_driver
                                        ?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>
                            <div
                                class="pl-3"
                                v-if="
                                    data.assistant.unloading1.uniform_driver
                                        .answer != true
                                "
                                v-for="(value, index) in data.assistant
                                    .unloading1.uniform_driver
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                    </template>
                    <template v-else> </template>
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    <!-- tempat process_loading_unloading -->
                    <strong> Loading {{ data.driver.loading.location }}</strong>
                    <br />
                    <!--  process_loading_unloading driver -->
                    <div
                        v-if="
                            data.driver.loading.process_loading_unloading !=
                            null
                        "
                    >
                        <p
                            :class="
                                data.driver.loading.process_loading_unloading
                                    ?.answer === true
                                    ? 'text-teal-600'
                                    : ' text-rose-600'
                            "
                        >
                            • Driver :
                            {{
                                data.driver.loading.process_loading_unloading
                                    ?.answer === true
                                    ? "Good"
                                    : "Not Good"
                            }}
                            <br />
                        </p>

                        <div
                            class="pl-3"
                            v-if="
                                data.driver.loading.process_loading_unloading
                                    .answer != true
                            "
                            v-for="(value, index) in data.driver.loading
                                .process_loading_unloading?.answerFalseValue"
                            :key="index"
                        >
                            ◦ {{ value }}
                        </div>
                    </div>
                    <div v-else>• Belum Ada Pengecekan SOP Loading <br /></div>
                    <!-- process_loading_unloading assistant -->
                    <div
                        v-if="
                            data.assistant.loading.process_loading_unloading !=
                            null
                        "
                    >
                        <p
                            :class="
                                data.assistant.loading.process_loading_unloading
                                    ?.answer === true
                                    ? 'text-teal-600'
                                    : ' text-rose-600'
                            "
                        >
                            • Asisten Driver :
                            {{
                                data.assistant.loading.process_loading_unloading
                                    ?.answer === true
                                    ? "Good"
                                    : "Not Good"
                            }}
                            <br />
                        </p>

                        <div
                            class="pl-3"
                            v-if="
                                data.assistant.loading.process_loading_unloading
                                    .answer != true
                            "
                            v-for="(value, index) in data.assistant.loading
                                .process_loading_unloading?.answerFalseValue"
                            :key="index"
                        >
                            ◦ {{ value }}
                        </div>
                    </div>

                    <!-- tempat unloading0 -->
                    <template
                        v-if="data.driver.unloading0?.location?.length > 0"
                    >
                        <strong>
                            Unloading
                            {{ data.driver.unloading0.location }}</strong
                        >
                        <br />
                        <!-- unloading0 process_loading_unloading-->
                        <div
                            v-if="
                                data.driver.unloading0
                                    .process_loading_unloading != null
                            "
                        >
                            <p
                                :class="
                                    data.driver.unloading0
                                        .process_loading_unloading?.answer ===
                                    true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Driver :
                                {{
                                    data.driver.unloading0
                                        .process_loading_unloading?.answer ===
                                    true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.driver.unloading0
                                        .process_loading_unloading.answer !=
                                    true
                                "
                                v-for="(value, index) in data.driver.unloading0
                                    .process_loading_unloading
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                        <div v-else>
                            • Belum Ada Pengecekan SOP Unloading <br />
                        </div>
                        <!-- unloading0 process_loading_unloading -->
                        <div
                            v-if="
                                data.assistant.unloading0
                                    .process_loading_unloading != null
                            "
                        >
                            <p
                                :class="
                                    data.assistant.unloading0
                                        .process_loading_unloading?.answer ===
                                    true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Asisten Driver :
                                {{
                                    data.assistant.unloading0
                                        .process_loading_unloading?.answer ===
                                    true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.assistant.unloading0
                                        .process_loading_unloading.answer !=
                                    true
                                "
                                v-for="(value, index) in data.assistant
                                    .unloading0.process_loading_unloading
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                    </template>
                    <!-- v if data.driver.unloading0.location itu berisi array [] kosongnan -->

                    <template v-else>
                        Belum Ada Pengecekan SOP Unloading <br />
                    </template>

                    <!-- tempat unloading2 -->
                    <template
                        v-if="data.driver.unloading1?.location?.length > 0"
                    >
                        <strong>
                            Unloading
                            {{ data.driver.unloading1.location }}</strong
                        >
                        <br />
                        <!-- unloading1 process_loading_unloading -->
                        <div
                            v-if="
                                data.driver.unloading1
                                    .process_loading_unloading != null
                            "
                        >
                            <p
                                :class="
                                    data.driver.unloading1
                                        .process_loading_unloading?.answer ===
                                    true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Driver :
                                {{
                                    data.driver.unloading1
                                        .process_loading_unloading?.answer ===
                                    true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.driver.unloading1
                                        .process_loading_unloading.answer !=
                                    true
                                "
                                v-for="(value, index) in data.driver.unloading1
                                    .process_loading_unloading
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                        <!-- unloading1 process_loading_unloading -->
                        <div
                            v-if="
                                data.assistant.unloading1
                                    .process_loading_unloading != null
                            "
                        >
                            <p
                                :class="
                                    data.assistant.unloading1
                                        .process_loading_unloading?.answer ===
                                    true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Asisten Driver :
                                {{
                                    data.assistant.unloading1
                                        .process_loading_unloading?.answer ===
                                    true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.assistant.unloading1
                                        .process_loading_unloading.answer !=
                                    true
                                "
                                v-for="(value, index) in data.assistant
                                    .unloading1.process_loading_unloading
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                    </template>
                    <template v-else> </template>
                </td>

                <td class="h-16 px-4 whitespace-nowrap">
                    <!-- tempat comuniation_with_operator -->
                    <strong> Loading {{ data.driver.loading.location }}</strong>
                    <br />
                    <!--  comuniation_with_operator driver -->
                    <div
                        v-if="
                            data.driver.loading.comuniation_with_operator !=
                            null
                        "
                    >
                        <p
                            :class="
                                data.driver.loading.comuniation_with_operator
                                    ?.answer === true
                                    ? 'text-teal-600'
                                    : ' text-rose-600'
                            "
                        >
                            • Driver :
                            {{
                                data.driver.loading.comuniation_with_operator
                                    ?.answer === true
                                    ? "Good"
                                    : "Not Good"
                            }}
                            <br />
                        </p>

                        <div
                            class="pl-3"
                            v-if="
                                data.driver.loading.comuniation_with_operator
                                    .answer != true
                            "
                            v-for="(value, index) in data.driver.loading
                                .comuniation_with_operator?.answerFalseValue"
                            :key="index"
                        >
                            ◦ {{ value }}
                        </div>
                    </div>
                    <div v-else>• Belum Ada Pengecekan SOP Loading <br /></div>
                    <!-- comuniation_with_operator assistant -->
                    <div
                        v-if="
                            data.assistant.loading.comuniation_with_operator !=
                            null
                        "
                    >
                        <p
                            :class="
                                data.assistant.loading.comuniation_with_operator
                                    ?.answer === true
                                    ? 'text-teal-600'
                                    : ' text-rose-600'
                            "
                        >
                            • Asisten Driver :
                            {{
                                data.assistant.loading.comuniation_with_operator
                                    ?.answer === true
                                    ? "Good"
                                    : "Not Good"
                            }}
                            <br />
                        </p>

                        <div
                            class="pl-3"
                            v-if="
                                data.assistant.loading.comuniation_with_operator
                                    .answer != true
                            "
                            v-for="(value, index) in data.assistant.loading
                                .comuniation_with_operator?.answerFalseValue"
                            :key="index"
                        >
                            ◦ {{ value }}
                        </div>
                    </div>

                    <!-- tempat unloading0 -->
                    <template
                        v-if="data.driver.unloading0?.location?.length > 0"
                    >
                        <strong>
                            Unloading
                            {{ data.driver.unloading0.location }}</strong
                        >
                        <br />
                        <!-- unloading0 comuniation_with_operator-->
                        <div
                            v-if="
                                data.driver.unloading0
                                    .comuniation_with_operator != null
                            "
                        >
                            <p
                                :class="
                                    data.driver.unloading0
                                        .comuniation_with_operator?.answer ===
                                    true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Driver :
                                {{
                                    data.driver.unloading0
                                        .comuniation_with_operator?.answer ===
                                    true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.driver.unloading0
                                        .comuniation_with_operator.answer !=
                                    true
                                "
                                v-for="(value, index) in data.driver.unloading0
                                    .comuniation_with_operator
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                        <div v-else>
                            • Belum Ada Pengecekan SOP Unloading <br />
                        </div>
                        <!-- unloading0 comuniation_with_operator -->
                        <div
                            v-if="
                                data.assistant.unloading0
                                    .comuniation_with_operator != null
                            "
                        >
                            <p
                                :class="
                                    data.assistant.unloading0
                                        .comuniation_with_operator?.answer ===
                                    true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Asisten Driver :
                                {{
                                    data.assistant.unloading0
                                        .comuniation_with_operator?.answer ===
                                    true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.assistant.unloading0
                                        .comuniation_with_operator.answer !=
                                    true
                                "
                                v-for="(value, index) in data.assistant
                                    .unloading0.comuniation_with_operator
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                    </template>
                    <!-- v if data.driver.unloading0.location itu berisi array [] kosongnan -->

                    <template v-else>
                        Belum Ada Pengecekan SOP Unloading <br />
                    </template>

                    <!-- tempat unloading2 -->
                    <template
                        v-if="data.driver.unloading1?.location?.length > 0"
                    >
                        <strong>
                            Unloading
                            {{ data.driver.unloading1.location }}</strong
                        >
                        <br />
                        <!-- unloading1 comuniation_with_operator -->
                        <div
                            v-if="
                                data.driver.unloading1
                                    .comuniation_with_operator != null
                            "
                        >
                            <p
                                :class="
                                    data.driver.unloading1
                                        .comuniation_with_operator?.answer ===
                                    true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Driver :
                                {{
                                    data.driver.unloading1
                                        .comuniation_with_operator?.answer ===
                                    true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.driver.unloading1
                                        .comuniation_with_operator.answer !=
                                    true
                                "
                                v-for="(value, index) in data.driver.unloading1
                                    .comuniation_with_operator
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                        <!-- unloading1 comuniation_with_operator -->
                        <div
                            v-if="
                                data.assistant.unloading1
                                    .comuniation_with_operator != null
                            "
                        >
                            <p
                                :class="
                                    data.assistant.unloading1
                                        .comuniation_with_operator?.answer ===
                                    true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Asisten Driver :
                                {{
                                    data.assistant.unloading1
                                        .comuniation_with_operator?.answer ===
                                    true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.assistant.unloading1
                                        .comuniation_with_operator.answer !=
                                    true
                                "
                                v-for="(value, index) in data.assistant
                                    .unloading1.comuniation_with_operator
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                    </template>
                    <template v-else> </template>
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    <!-- tempat quality_unit_concern -->
                    <strong> Loading {{ data.driver.loading.location }}</strong>
                    <br />
                    <!--  quality_unit_concern driver -->
                    <div
                        v-if="data.driver.loading.quality_unit_concern != null"
                    >
                        <p
                            :class="
                                data.driver.loading.quality_unit_concern
                                    ?.answer === true
                                    ? 'text-teal-600'
                                    : ' text-rose-600'
                            "
                        >
                            • Driver :
                            {{
                                data.driver.loading.quality_unit_concern
                                    ?.answer === true
                                    ? "Good"
                                    : "Not Good"
                            }}
                            <br />
                        </p>

                        <div
                            class="pl-3"
                            v-if="
                                data.driver.loading.quality_unit_concern
                                    .answer != true
                            "
                            v-for="(value, index) in data.driver.loading
                                .quality_unit_concern?.answerFalseValue"
                            :key="index"
                        >
                            ◦ {{ value }}
                        </div>
                    </div>
                    <div v-else>• Belum Ada Pengecekan SOP Loading <br /></div>
                    <!-- quality_unit_concern assistant -->
                    <div
                        v-if="
                            data.assistant.loading.quality_unit_concern != null
                        "
                    >
                        <p
                            :class="
                                data.assistant.loading.quality_unit_concern
                                    ?.answer === true
                                    ? 'text-teal-600'
                                    : ' text-rose-600'
                            "
                        >
                            • Asisten Driver :
                            {{
                                data.assistant.loading.quality_unit_concern
                                    ?.answer === true
                                    ? "Good"
                                    : "Not Good"
                            }}
                            <br />
                        </p>

                        <div
                            class="pl-3"
                            v-if="
                                data.assistant.loading.quality_unit_concern
                                    .answer != true
                            "
                            v-for="(value, index) in data.assistant.loading
                                .quality_unit_concern?.answerFalseValue"
                            :key="index"
                        >
                            ◦ {{ value }}
                        </div>
                    </div>

                    <!-- tempat unloading0 -->
                    <template
                        v-if="data.driver.unloading0?.location?.length > 0"
                    >
                        <strong>
                            Unloading
                            {{ data.driver.unloading0.location }}</strong
                        >
                        <br />
                        <!-- unloading0 quality_unit_concern-->
                        <div
                            v-if="
                                data.driver.unloading0.quality_unit_concern !=
                                null
                            "
                        >
                            <p
                                :class="
                                    data.driver.unloading0.quality_unit_concern
                                        ?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Driver :
                                {{
                                    data.driver.unloading0.quality_unit_concern
                                        ?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.driver.unloading0.quality_unit_concern
                                        .answer != true
                                "
                                v-for="(value, index) in data.driver.unloading0
                                    .quality_unit_concern?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                        <div v-else>
                            • Belum Ada Pengecekan SOP Unloading <br />
                        </div>
                        <!-- unloading0 quality_unit_concern -->
                        <div
                            v-if="
                                data.assistant.unloading0
                                    .quality_unit_concern != null
                            "
                        >
                            <p
                                :class="
                                    data.assistant.unloading0
                                        .quality_unit_concern?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Asisten Driver :
                                {{
                                    data.assistant.unloading0
                                        .quality_unit_concern?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.assistant.unloading0
                                        .quality_unit_concern.answer != true
                                "
                                v-for="(value, index) in data.assistant
                                    .unloading0.quality_unit_concern
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                    </template>
                    <!-- v if data.driver.unloading0.location itu berisi array [] kosongnan -->

                    <template v-else>
                        Belum Ada Pengecekan SOP Unloading <br />
                    </template>

                    <!-- tempat unloading2 -->
                    <template
                        v-if="data.driver.unloading1?.location?.length > 0"
                    >
                        <strong>
                            Unloading
                            {{ data.driver.unloading1.location }}</strong
                        >
                        <br />
                        <!-- unloading1 quality_unit_concern -->
                        <div
                            v-if="
                                data.driver.unloading1.quality_unit_concern !=
                                null
                            "
                        >
                            <p
                                :class="
                                    data.driver.unloading1.quality_unit_concern
                                        ?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Driver :
                                {{
                                    data.driver.unloading1.quality_unit_concern
                                        ?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.driver.unloading1.quality_unit_concern
                                        .answer != true
                                "
                                v-for="(value, index) in data.driver.unloading1
                                    .quality_unit_concern?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                        <!-- unloading1 quality_unit_concern -->
                        <div
                            v-if="
                                data.assistant.unloading1
                                    .quality_unit_concern != null
                            "
                        >
                            <p
                                :class="
                                    data.assistant.unloading1
                                        .quality_unit_concern?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Asisten Driver :
                                {{
                                    data.assistant.unloading1
                                        .quality_unit_concern?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.assistant.unloading1
                                        .quality_unit_concern.answer != true
                                "
                                v-for="(value, index) in data.assistant
                                    .unloading1.quality_unit_concern
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                    </template>
                    <template v-else> </template>
                </td>

                <td class="h-16 px-4 whitespace-nowrap">
                    <!-- tempat sop_in_loading_unloading_area -->
                    <strong> Loading {{ data.driver.loading.location }}</strong>
                    <br />
                    <!--  sop_in_loading_unloading_area driver -->
                    <div
                        v-if="
                            data.driver.loading.sop_in_loading_unloading_area !=
                            null
                        "
                    >
                        <p
                            :class="
                                data.driver.loading
                                    .sop_in_loading_unloading_area?.answer ===
                                true
                                    ? 'text-teal-600'
                                    : ' text-rose-600'
                            "
                        >
                            • Driver :
                            {{
                                data.driver.loading
                                    .sop_in_loading_unloading_area?.answer ===
                                true
                                    ? "Good"
                                    : "Not Good"
                            }}
                            <br />
                        </p>

                        <div
                            class="pl-3"
                            v-if="
                                data.driver.loading
                                    .sop_in_loading_unloading_area.answer !=
                                true
                            "
                            v-for="(value, index) in data.driver.loading
                                .sop_in_loading_unloading_area
                                ?.answerFalseValue"
                            :key="index"
                        >
                            ◦ {{ value }}
                        </div>
                    </div>
                    <div v-else>• Belum Ada Pengecekan SOP Loading <br /></div>
                    <!-- sop_in_loading_unloading_area assistant -->
                    <div
                        v-if="
                            data.assistant.loading
                                .sop_in_loading_unloading_area != null
                        "
                    >
                        <p
                            :class="
                                data.assistant.loading
                                    .sop_in_loading_unloading_area?.answer ===
                                true
                                    ? 'text-teal-600'
                                    : ' text-rose-600'
                            "
                        >
                            • Asisten Driver :
                            {{
                                data.assistant.loading
                                    .sop_in_loading_unloading_area?.answer ===
                                true
                                    ? "Good"
                                    : "Not Good"
                            }}
                            <br />
                        </p>

                        <div
                            class="pl-3"
                            v-if="
                                data.assistant.loading
                                    .sop_in_loading_unloading_area.answer !=
                                true
                            "
                            v-for="(value, index) in data.assistant.loading
                                .sop_in_loading_unloading_area
                                ?.answerFalseValue"
                            :key="index"
                        >
                            ◦ {{ value }}
                        </div>
                    </div>

                    <!-- tempat unloading0 -->
                    <template
                        v-if="data.driver.unloading0?.location?.length > 0"
                    >
                        <strong>
                            Unloading
                            {{ data.driver.unloading0.location }}</strong
                        >
                        <br />
                        <!-- unloading0 sop_in_loading_unloading_area-->
                        <div
                            v-if="
                                data.driver.unloading0
                                    .sop_in_loading_unloading_area != null
                            "
                        >
                            <p
                                :class="
                                    data.driver.unloading0
                                        .sop_in_loading_unloading_area
                                        ?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Driver :
                                {{
                                    data.driver.unloading0
                                        .sop_in_loading_unloading_area
                                        ?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.driver.unloading0
                                        .sop_in_loading_unloading_area.answer !=
                                    true
                                "
                                v-for="(value, index) in data.driver.unloading0
                                    .sop_in_loading_unloading_area
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                        <div v-else>
                            • Belum Ada Pengecekan SOP Unloading <br />
                        </div>
                        <!-- unloading0 sop_in_loading_unloading_area -->
                        <div
                            v-if="
                                data.assistant.unloading0
                                    .sop_in_loading_unloading_area != null
                            "
                        >
                            <p
                                :class="
                                    data.assistant.unloading0
                                        .sop_in_loading_unloading_area
                                        ?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Asisten Driver :
                                {{
                                    data.assistant.unloading0
                                        .sop_in_loading_unloading_area
                                        ?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.assistant.unloading0
                                        .sop_in_loading_unloading_area.answer !=
                                    true
                                "
                                v-for="(value, index) in data.assistant
                                    .unloading0.sop_in_loading_unloading_area
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                    </template>
                    <!-- v if data.driver.unloading0.location itu berisi array [] kosongnan -->

                    <template v-else>
                        Belum Ada Pengecekan SOP Unloading <br />
                    </template>

                    <!-- tempat unloading2 -->
                    <template
                        v-if="data.driver.unloading1?.location?.length > 0"
                    >
                        <strong>
                            Unloading
                            {{ data.driver.unloading1.location }}</strong
                        >
                        <br />
                        <!-- unloading1 sop_in_loading_unloading_area -->
                        <div
                            v-if="
                                data.driver.unloading1
                                    .sop_in_loading_unloading_area != null
                            "
                        >
                            <p
                                :class="
                                    data.driver.unloading1
                                        .sop_in_loading_unloading_area
                                        ?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Driver :
                                {{
                                    data.driver.unloading1
                                        .sop_in_loading_unloading_area
                                        ?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.driver.unloading1
                                        .sop_in_loading_unloading_area.answer !=
                                    true
                                "
                                v-for="(value, index) in data.driver.unloading1
                                    .sop_in_loading_unloading_area
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                        <!-- unloading1 sop_in_loading_unloading_area -->
                        <div
                            v-if="
                                data.assistant.unloading1
                                    .sop_in_loading_unloading_area != null
                            "
                        >
                            <p
                                :class="
                                    data.assistant.unloading1
                                        .sop_in_loading_unloading_area
                                        ?.answer === true
                                        ? 'text-teal-600'
                                        : ' text-rose-600'
                                "
                            >
                                • Asisten Driver :
                                {{
                                    data.assistant.unloading1
                                        .sop_in_loading_unloading_area
                                        ?.answer === true
                                        ? "Good"
                                        : "Not Good"
                                }}
                                <br />
                            </p>

                            <div
                                class="pl-3"
                                v-if="
                                    data.assistant.unloading1
                                        .sop_in_loading_unloading_area.answer !=
                                    true
                                "
                                v-for="(value, index) in data.assistant
                                    .unloading1.sop_in_loading_unloading_area
                                    ?.answerFalseValue"
                                :key="index"
                            >
                                ◦ {{ value }}
                            </div>
                        </div>
                    </template>
                    <template v-else> </template>
                </td>
            </tr>
        </VDataTable>
        <div class="px-4 py-6">
            <VPagination
                :pagination="pagination"
                @next="nextPaginate"
                @previous="previousPaginate"
            />
        </div>
    </div>
    <VAlert
        :open-dialog="openAlert"
        @closeAlert="closeAlert"
        @submitAlert="deleteHandle"
        type="danger"
        :headerLabel="alertData.headerLabel"
        :content-label="alertData.contentLabel"
        :close-label="alertData.closeLabel"
        :submit-label="alertData.submitLabel"
    />
    <!-- <VModalForm :data="itemSelected" :update-action="updateAction" :open-dialog="openModalForm" @close="closeModalForm"
        :additional="additional" @successSubmit="successSubmit" ref="modalForm" /> -->
</template>

<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import dayjs from "dayjs";
import { notify } from "notiwind";
import { string, object } from "vue-types";
import { Head } from "@inertiajs/vue3";
import { ref, onMounted, reactive } from "vue";
import AppLayout from "@/layouts/apps.vue";
import debounce from "@/composables/debounce";
import VDropdownEditMenu from "@/components/VDropdownEditMenu/index.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VPagination from "@/components/VPagination/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VLoading from "@/components/VLoading/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VButton from "@/components/VButton/index.vue";
import VBadge from "@/components/VBadge/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VEdit from "@/components/src/icons/VEdit.vue";
import VTrash from "@/components/src/icons/VTrash.vue";
import VFilter from "./Filter.vue";
// import VModalForm from './ModalForm.vue';
import { router } from "@inertiajs/vue3";
import route from "ziggy-js";

const query = ref([]);
const filter = ref({});
const searchFilter = ref("");
const dateFilter = ref("");
const updateAction = ref(false);
const openModalForm = ref(false);
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Manajemen Data",
        active: false,
    },
    {
        name: "Data Pengecekan SOP",
        active: true,
        to: route("sop-check.index"),
    },
];

const successSubmit = () => {
    isLoading.value = true;
    getData(pagination.value.current_page);
};

const pagination = ref({
    count: "",
    current_page: 1,
    per_page: "",
    total: 0,
    total_pages: 1,
});
const alertData = reactive({
    headerLabel: "",
    contentLabel: "",
    closeLabel: "",
    submitLabel: "",
});
const itemSelected = ref({});
const openAlert = ref(false);
const heads = [
    "No",
    "No Pengiriman",
    "Nama Driver",
    "Jenis Driver",
    "Seragam / Perlengkapan	",
    "Proses Loading / Unloading",
    "Komunikatif kepada petugas koordinator area",
    "Kepedulian quality Unit yang dibawa",
    "SOP dalam area lingkup tempat Loading & Unloading",
];
const isLoading = ref(true);

const props = defineProps({
    title: string(),
    additional: object(),
});

const getData = debounce(async (page) => {
    axios
        .get(route("sop-check.getdata"), {
            params: {
                search: searchFilter.value,

                start_delivery_date: filter.value.start_delivery_date
                    ? filter.value.start_delivery_date
                    : "",
                end_delivery_date: filter.value.end_delivery_date
                    ? filter.value.end_delivery_date
                    : "",

                driver: filter.value.filter_driver
                    ? filter.value.filter_driver
                    : "",
                assistant_driver: filter.value.filter_assistant_driver
                    ? filter.value.filter_assistant_driver
                    : "",
            },
        })
        .then((res) => {
            query.value = res.data.data;
            pagination.value = res.data.meta.pagination;
        })
        .catch((res) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: res.response.data.message,
                },
                2500
            );
        })
        .finally(() => (isLoading.value = false));
}, 500);

const nextPaginate = () => {
    pagination.value.current_page += 1;
    isLoading.value = true;
    getData(pagination.value.current_page);
};

const previousPaginate = () => {
    pagination.value.current_page -= 1;
    isLoading.value = true;
    getData(pagination.value.current_page);
};

const searchHandle = (search) => {
    searchFilter.value = search;
    isLoading.value = true;
    getData(1);
};

const applyFilter = (data) => {
    filter.value = data;
    isLoading.value = true;
    console.log(filter.value);
    getData();
};

const clearFilter = (data) => {
    filter.value = data;
    isLoading.value = true;
    getData();
};

const closeAlert = () => {
    itemSelected.value = ref({});
    openAlert.value = false;
};

const importExcel = () => {
    axios
        .get(route("sop-check.export"), {
            params: {
                search: searchFilter.value,
                start_delivery_date: filter.value.start_delivery_date
                    ? filter.value.start_delivery_date
                    : "",
                end_delivery_date: filter.value.end_delivery_date
                    ? filter.value.end_delivery_date
                    : "",
                driver: filter.value.filter_driver
                    ? filter.value.filter_driver
                    : "",
                assistant_driver: filter.value.filter_assistant_driver
                    ? filter.value.filter_assistant_driver
                    : "",
            },
            responseType: "blob", // Ini penting agar respons diinterpretasikan sebagai biner
        })
        .then((res) => {
            if (res.data.type === "application/json") {
                const reader = new FileReader();
                reader.onload = () => {
                    const result = JSON.parse(reader.result);
                    notify(
                        {
                            type: "error",
                            group: "top",
                            text: result.meta.message,
                        },
                        2500
                    );
                };
                reader.readAsText(res.data);
            } else {
                const url = window.URL.createObjectURL(new Blob([res.data]));
                const link = document.createElement("a");
                link.href = url;
                link.setAttribute("download", "sop-marka.xlsx");
                document.body.appendChild(link);
                link.click();
                link.remove();

                notify(
                    {
                        type: "success",
                        group: "top",
                        text: "File berhasil diunduh",
                    },
                    2500
                );
            }
        })
        .catch((res) => {
            console.log("Error", res);
            notify(
                {
                    type: "error",
                    group: "top",
                    text: "Terjadi kesalahan saat mengunduh file",
                },
                2500
            );
        })
        .finally(() => (isLoading.value = false));
};

const generateExcel = () => {
    isLoading.value = true;
    importExcel();
};

onMounted(() => {
    getData(1);
});
</script>
