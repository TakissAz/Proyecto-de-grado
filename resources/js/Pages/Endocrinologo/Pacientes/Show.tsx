import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Alerta from '@/Components/ui/alerta';
import PerfilCabecera from './Show/PerfilCabecera';
import PerfilDatosPersonales from './Show/PerfilDatosPersonales';
import PerfilAccesosRapidos from './Show/PerfilAccesosRapidos';
import type { PageProps } from '@/types';
import { visitaSuave } from '@/Config/inertia';

interface PacienteRow {
    id_paciente: number;
    ci: string;
    nombre_completo?: string | null;
    fecha_nacimiento: string;
    edad?: number | null;
    sexo: string;
    telefono?: string | null;
    direccion?: string | null;
    ocupacion?: string | null;
    estado_civil?: string | null;
    fecha_registro?: string | null;
    observaciones?: string | null;
    estado: 'activo' | 'inactivo';
    user?: { name?: string | null; email?: string | null; avatar_url?: string | null } | null;
}

interface Props extends PageProps {
    paciente: PacienteRow;
}

export default function Show({ paciente, flash }: Props) {
    const id = paciente.id_paciente;
    const nombre = paciente.nombre_completo ?? paciente.user?.name ?? 'Paciente';

    function enviarEstado(accion: 'activar' | 'inactivar') {
        router.patch(`/endocrinologo/pacientes/${id}/${accion}`, {}, visitaSuave);
    }

    return (
        <AuthenticatedLayout title="Perfil de paciente">
            <Head title={`Paciente: ${paciente.ci}`} />

            <div className="space-y-5">
                {flash?.error && <Alerta tipo="error">{flash.error}</Alerta>}

                {/* Cabecera tipo perfil */}
                <PerfilCabecera
                    id={id}
                    nombre={nombre}
                    ci={paciente.ci}
                    email={paciente.user?.email}
                    avatarUrl={paciente.user?.avatar_url}
                    edad={paciente.edad}
                    estado={paciente.estado}
                    onActivar={() => enviarEstado('activar')}
                    onInactivar={() => enviarEstado('inactivar')}
                />

                {/* Contenido en 2 columnas */}
                <div className="grid grid-cols-1 gap-5 lg:grid-cols-5">
                    <div className="lg:col-span-3">
                        <PerfilDatosPersonales
                            sexo={paciente.sexo}
                            fechaNacimiento={paciente.fecha_nacimiento}
                            edad={paciente.edad}
                            telefono={paciente.telefono}
                            direccion={paciente.direccion}
                            ocupacion={paciente.ocupacion}
                            estadoCivil={paciente.estado_civil}
                            fechaRegistro={paciente.fecha_registro}
                            observaciones={paciente.observaciones}
                        />
                    </div>
                    <div className="lg:col-span-2">
                        <PerfilAccesosRapidos idPaciente={id} />
                    </div>
                </div>
            </div>

        </AuthenticatedLayout>
    );
}
