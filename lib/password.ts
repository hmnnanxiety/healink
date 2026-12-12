import { hash } from "bcryptjs";
export const hashPassword = (value: string) => hash(value, 12);
