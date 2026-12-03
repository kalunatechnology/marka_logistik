const plugin = require("tailwindcss/plugin");

/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        "./resources/**/*.blade.php",
        "./resources/**/*.js",
        "./resources/**/*.vue",
    ],
    theme: {
        extend: {
            colors: {
                brand: {
                    primary: "#0876CD",
                    "primary-dark": "#163D64",
                    "primary-soft": "#BAE6FD",
                    "primary-pale": "#E7F2FF",
                    muted: "#64748B",
                },
                primary: {
                    DEFAULT: "#0876CD",
                    hover: "#1E88E5",
                    active: "#163D64",
                },
                danger: {
                    DEFAULT: "#DC2626",
                    hover: "#EF4444",
                    active: "#B91C1C",
                },
                success: {
                    DEFAULT: "#10B981",
                    hover: "#34D399",
                    active: "#059669",
                },
                tertiary: {
                    DEFAULT: "#475569",
                    hover: "#64748B",
                    active: "#334155",
                    disabled: "#94A3B8",
                },
                white: "#FFFFFF",
                grey: "#94A3B8",
            },
            boxShadow: {
                DEFAULT: "0 1px 3px rgba(0, 0, 0, 0.04)",
                card: "0 1px 3px rgba(0, 0, 0, 0.04)",
                "card-md": "0 4px 12px rgba(8, 118, 205, 0.08)",
                md: "0 4px 6px -1px rgba(0, 0, 0, 0.08), 0 2px 4px -1px rgba(0, 0, 0, 0.02)",
                lg: "0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.01)",
                xl: "0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 10px 10px -5px rgba(0, 0, 0, 0.01)",
            },
            fontFamily: {
                sans: ["Fira Sans", "Inter", "ui-sans-serif", "system-ui", "sans-serif"],
                inter: ["Fira Sans", "Inter", "sans-serif"],
                tinos: ["Tinos", "serif"],
            },
        },
    },
    plugins: [
        require("@tailwindcss/forms"),
        plugin(({ addVariant, e }) => {
            addVariant("sidebar-expanded", ({ modifySelectors, separator }) => {
                modifySelectors(
                    ({ className }) =>
                        `.sidebar-expanded .${e(`sidebar-expanded${separator}${className}`)}`
                );
            });
        }),
    ],
};
