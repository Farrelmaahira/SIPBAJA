import { useState, type FC, type FormEvent } from 'react';
import { useNavigate } from 'react-router-dom';
import axios from 'axios';
import { useAuth } from '../../hooks/useAuth';
import LoginTemplate from '../../components/templates/General/LoginTemplate';
import { getRoleDashboardPath } from '../../utils/role';
import { extractServerErrors } from '../../utils/fileValidation';

export const Login: FC = () => {
  const navigate = useNavigate();
  const { login } = useAuth();

  const [data, setDataState] = useState<{
    login: string;
    password: string;
    remember: boolean;
    [key: string]: unknown;
  }>({
    login: '',
    password: '',
    remember: false,
  });

  const [processing, setProcessing] = useState(false);
  const [errors, setErrors] = useState<Record<string, string>>({});

  const setData = (fieldOrObj: any, value?: any) => {
    if (typeof fieldOrObj === 'string') {
      setDataState((prev) => ({ ...prev, [fieldOrObj]: value }));
    } else if (typeof fieldOrObj === 'object' && fieldOrObj !== null) {
      setDataState((prev) => ({ ...prev, ...fieldOrObj }));
    }
  };

  const handleShortcutLogin = async (email: string) => {
    setProcessing(true);
    setErrors({});
    try {
      // In development, we use 'password123' as defined in Seeders
      const res = await login(email, 'password123', false);
      const targetPath = getRoleDashboardPath(
        res.role || res.user.role?.nama || res.user.Role?.nama
      );
      navigate(targetPath, { replace: true });
    } catch (err: unknown) {
      if (axios.isAxiosError(err) && err.response?.data) {
        const { message, fieldErrors } = extractServerErrors(err);
        setErrors(
          Object.keys(fieldErrors).length > 0
            ? fieldErrors
            : { login: message || 'Gagal masuk menggunakan shortcut.' }
        );
      } else if (err instanceof Error) {
        setErrors({ login: err.message });
      } else {
        setErrors({ login: 'Gagal masuk menggunakan shortcut.' });
      }
    } finally {
      setProcessing(false);
    }
  };

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setProcessing(true);
    setErrors({});

    try {
      const res = await login(data.login, data.password, Boolean(data.remember));
      const targetPath = getRoleDashboardPath(
        res.role || res.user.role?.nama || res.user.Role?.nama
      );
      navigate(targetPath, { replace: true });
    } catch (err: unknown) {
      if (axios.isAxiosError(err) && err.response?.data) {
        const { message, fieldErrors } = extractServerErrors(err);
        setErrors(
          Object.keys(fieldErrors).length > 0
            ? fieldErrors
            : { login: message || 'Gagal masuk. Periksa kembali username dan password Anda.' }
        );
      } else if (err instanceof Error) {
        setErrors({ login: err.message });
      } else {
        setErrors({ login: 'Gagal masuk. Periksa kembali username dan password Anda.' });
      }
    } finally {
      setProcessing(false);
    }
  };

  return (
    <LoginTemplate
      form={{
        data,
        setData,
        processing,
        errors,
        onShortcutLogin: handleShortcutLogin,
      }}
      onSubmit={handleSubmit}
    />
  );
};

export default Login;
