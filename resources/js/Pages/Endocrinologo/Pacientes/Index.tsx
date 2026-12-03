import { useEffect, useRef, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Alerta from '@/Components/ui/alerta';
import { BotonLink } from '@/Components/ui/boton';
import PacientesToolbar from '@/Components/Pacientes/PacientesToolbar';
import PacientesTabla, { type PacienteRow } from '@/Components/Pacientes/PacientesTabla';
import PacientesPaginacion from '@/Components/Pacientes/PacientesPaginacion';
import type { PageProps } from '@/types';
import { visitaSuave } from '@/Config/inertia';

interface PaginatedPacientes {
  data: PacienteRow[];
  meta: { current_page: number; last_page: number; per_page: number; total: number };
}

interface Filters {
  buscar: string;
  estado: '' | 'activo' | 'inactivo';
}

interface Props extends PageProps {
  pacientes: PaginatedPacientes;
  filtros: Filters;
}

export default function Index({ pacientes, filtros, flash }: Props) {
  const [buscar, setBuscar] = useState(filtros.buscar ?? '');
  const [estado, setEstado] = useState<'' | 'activo' | 'inactivo'>(filtros.estado ?? '');
  const buscarRef = useRef(buscar);
  buscarRef.current = buscar;

  useEffect(() => {
    setBuscar(filtros.buscar ?? '');
    setEstado(filtros.estado ?? '');
  }, [filtros.buscar, filtros.estado]);

  function aplicarFiltros(pagina = 1, estadoSeleccionado = estado) {
    const params = new URLSearchParams();
    if (buscarRef.current.trim()) params.set('buscar', buscarRef.current.trim());
    if (estadoSeleccionado) params.set('estado', estadoSeleccionado);
    params.set('page', String(pagina));
    router.get('/endocrinologo/pacientes', Object.fromEntries(params.entries()), visitaSuave);
  }

  function limpiarFiltros() {
    setBuscar('');
    setEstado('');
    router.get('/endocrinologo/pacientes', {}, visitaSuave);
  }

  function filtrarPorEstado(nuevoEstado: '' | 'activo' | 'inactivo') {
    setEstado(nuevoEstado);
    aplicarFiltros(1, nuevoEstado);
  }

  function cambiarEstado(idPaciente: number, accion: 'activar' | 'inactivar') {
    router.patch(`/endocrinologo/pacientes/${idPaciente}/${accion}`, {}, visitaSuave);
  }

  return (
    <AuthenticatedLayout title="Pacientes">
      <Head title="Pacientes - Endocrinologo" />

      <div className="space-y-5">
        {flash?.error && <Alerta tipo="error">{flash.error}</Alerta>}
        {flash?.nueva_consulta_paciente_id && (
          <Alerta tipo="success">
            <span>Paciente registrada. Puedes iniciar la primera consulta.</span>
            <BotonLink
              href={`/endocrinologo/pacientes/${flash.nueva_consulta_paciente_id}`}
              variante="ghost"
              className="!p-0 font-semibold text-brand-green-dark hover:underline dark:text-brand-green"
            >
              Ver perfil →
            </BotonLink>
          </Alerta>
        )}

        <div className="card-elevated overflow-hidden">
          <PacientesToolbar
            total={pacientes.meta.total}
            buscar={buscar}
            onBuscarChange={setBuscar}
            onSubmit={() => aplicarFiltros(1)}
            onLimpiar={limpiarFiltros}
            estado={estado}
            onEstadoChange={filtrarPorEstado}
          />

          <PacientesTabla pacientes={pacientes.data} onCambiarEstado={cambiarEstado} mostrarEstado={false} />

          <PacientesPaginacion
            mostrando={pacientes.data.length}
            total={pacientes.meta.total}
            paginaActual={pacientes.meta.current_page}
            ultimaPagina={pacientes.meta.last_page}
            onCambiarPagina={aplicarFiltros}
          />
        </div>
      </div>
    </AuthenticatedLayout>
  );
}
