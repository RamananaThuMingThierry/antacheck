import { Navigate, Outlet } from "react-router-dom";
import { useAuth } from "../hooks/useAuth";

export function RequireAuth() {
    const user = useAuth();

    return user === null ? <Navigate to="/login" replace /> : <Outlet />;
}
