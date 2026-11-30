import { useState, useEffect, type FC } from 'react';
import { useSearchParams } from 'react-router-dom';
import axios from 'axios';
import { adminService } from '../../../services/adminService';
import RolePermissionTemplate from '../../../components/templates/Admin/RolePermissionTemplate';
import PermissionMatrix, {
  type GroupedPermissions,
} from '../../../components/organisms/PermissionMatrix';

export const RolePermissionIndex: FC = () => {
  const [searchParams] = useSearchParams();
  const queryRoleId = searchParams.get('role_id');

  const [roles, setRoles] = useState<Array<{ id: number; nama: string }>>([]);
  const [groupedPermissions, setGroupedPermissions] = useState<GroupedPermissions>({});
  const [assignments, setAssignments] = useState<Record<string, number[]>>({});
  const [roleId, setRoleId] = useState<string>(queryRoleId || '');
  const [checked, setChecked] = useState<number[]>([]);
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [saving, setSaving] = useState(false);
  const [isLoading, setIsLoading] = useState(true);
  const [flash, setFlash] = useState<{ type: 'success' | 'error'; message: string } | null>(null);

  useEffect(() => {
    const controller = new AbortController();
    setIsLoading(true);

    adminService
      .getRolePermissions(queryRoleId ? Number(queryRoleId) : undefined, controller.signal)
      .then((data) => {
        if (data.roles) setRoles(data.roles);
        if (data.grouped_permissions) setGroupedPermissions(data.grouped_permissions as unknown as GroupedPermissions);
        if (data.assignments) {
          const stringified: Record<string, number[]> = {};
          for (const [k, v] of Object.entries(data.assignments)) {
            stringified[String(k)] = v;
          }
          setAssignments(stringified);
        }

        const initialRole = queryRoleId || (data.selected_role_id ? String(data.selected_role_id) : '');
        if (initialRole) {
          setRoleId(initialRole);
          setChecked(data.assignments?.[Number(initialRole)] || []);
        }
      })
      .catch((err) => {
        if (axios.isCancel(err)) return;
        console.error('Failed to fetch role permissions:', err);
      })
      .finally(() => {
        setIsLoading(false);
      });

    return () => {
      controller.abort();
    };
  }, [queryRoleId]);

  const pickRole = (id: string) => {
    setRoleId(id);
    setChecked(id ? assignments[id] || [] : []);
  };

  const toggle = (permissionId: number) => {
    setChecked((prev) =>
      prev.includes(permissionId)
        ? prev.filter((id) => id !== permissionId)
        : [...prev, permissionId]
    );
  };

  const save = async () => {
    if (!roleId) return;
    setSaving(true);
    try {
      await adminService.updateRolePermissions(roleId, checked);
      setAssignments((prev) => ({
        ...prev,
        [roleId]: checked,
      }));
      setConfirmOpen(false);
      setFlash({ type: 'success', message: 'Hak akses berhasil disimpan.' });
    } catch (err: any) {
      console.error('Failed to save permissions:', err);
      setFlash({
        type: 'error',
        message: err?.response?.data?.message || 'Gagal menyimpan hak akses.',
      });
    } finally {
      setSaving(false);
    }
  };

  const submit = () => {
    if (checked.length === 0) {
      setConfirmOpen(true);
      return;
    }
    save();
  };

  return (
    <RolePermissionTemplate
      roles={roles}
      roleId={roleId}
      onRoleChange={pickRole}
      onSubmit={submit}
      saving={saving}
      isLoading={isLoading}
      confirmOpen={confirmOpen}
      onCancelConfirm={() => setConfirmOpen(false)}
      onConfirmRevokeAll={save}
      flashType={flash?.type}
      flashMessage={flash?.message ?? null}
      onDismissFlash={() => setFlash(null)}
    >
      <PermissionMatrix
        groupedPermissions={groupedPermissions}
        checked={checked}
        onToggle={toggle}
      />
    </RolePermissionTemplate>
  );
};

export default RolePermissionIndex;
