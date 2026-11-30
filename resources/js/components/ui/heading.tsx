import type { ReactNode } from "react";

type HeadingProps = { children: ReactNode };

export const Heading = ({ children }: HeadingProps) => <h1>{children}</h1>;
