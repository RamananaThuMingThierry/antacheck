import { createContext, useContext } from "react";

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
    const user = document.getElementById("app").dataset.user ?? null;

    return <AuthContext.Provider value={user}>{children}</AuthContext.Provider>;
}

export function useAuth() {
    return useContext(AuthContext);
}
