import { Inertia } from "@inertiajs/inertia";
import {
    Head,
    Link,
    useForm,
    usePage as baseUsePage,
    useRemember,
    createInertiaApp,
} from "@inertiajs/inertia-vue3";

export const router = Inertia;

export function usePage() {
    const page = baseUsePage();
    const propsRef = page.props;

    // Support both Inertia v2 (`usePage().props.foo`) and v0.6 (`usePage().props.value.foo`)
    const propsProxy = new Proxy(propsRef, {
        get(target, prop) {
            if (prop === "value") {
                return target.value;
            }
            if (prop in target) {
                return Reflect.get(target, prop);
            }
            return target.value ? target.value[prop] : undefined;
        },
        has(target, prop) {
            return prop in target || (target.value ? prop in target.value : false);
        },
    });

    return {
        ...page,
        props: propsProxy,
    };
}

export { Head, Link, useForm, useRemember, createInertiaApp };
export default {
    Head,
    Link,
    useForm,
    usePage,
    useRemember,
    createInertiaApp,
    router,
};

