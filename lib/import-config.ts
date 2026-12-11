export function importDirectory() {
  return process.env.VERCEL ? undefined : process.env.HEALINK_IMPORT_DIR;
}
