# Contribuir a Greenter

Gracias por ayudar a mejorar Greenter. Las contribuciones deben mantener la compatibilidad con PHP 8.1+, las reglas de SUNAT y la separación entre paquetes del monorepo.

## Antes de empezar

1. Revisa los issues y los Pull Requests abiertos antes de implementar una idea.
2. Para cambios grandes, abre primero un issue explicando el caso de uso.
3. No incluyas certificados, credenciales, XML de contribuyentes ni datos personales reales.

## Flujo de trabajo

```bash
git clone https://github.com/<tu-usuario>/greenter.git
cd greenter
git remote add upstream https://github.com/thegreenter/greenter.git
git switch -c feature/descripcion-corta
```

Mantén tu rama actualizada antes de abrir el Pull Request:

```bash
git fetch upstream
git rebase upstream/master
```

## Código y pruebas

- Coloca el cambio en el paquete responsable dentro de `packages/`.
- Reutiliza contratos y utilidades existentes antes de crear una abstracción nueva.
- Añade o actualiza pruebas PHPUnit para cada comportamiento nuevo.
- Para XML, usa fixtures mínimos y deterministas en `tests/Fixtures`.
- Ejecuta las verificaciones definidas por el proyecto antes de enviar el cambio:

```bash
composer install
composer test
composer lint
```

Para una ejecución rápida igual a CI, excluye las pruebas que requieren servicios externos:

```bash
vendor/bin/phpunit --exclude-group integration,manual
composer lint:ci
```

## Pull Requests

El título debe explicar el cambio, por ejemplo `fix(xml): validate transport remittance data`. La descripción debe incluir:

- problema y solución;
- paquete afectado;
- pruebas ejecutadas;
- cambios incompatibles, si existen.

Un mantenedor revisará el diseño, las pruebas y la compatibilidad con SUNAT antes de integrar el cambio.
