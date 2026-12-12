import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  outputFileTracingIncludes: {
    "/api/reports/upload": ["./lib/etl/*.mjs", "./lib/etl/kulon-progo.json"],
  },
  experimental: {
    agentFeedback: true,
    serverActions: { bodySizeLimit: process.env.VERCEL ? "1mb" : "258mb" },
  },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
