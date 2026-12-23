# Colla Gastronómica — Complemento para Home Assistant

Este complemento ejecuta la aplicación **Colla Gastronómica** (PHP + Apache) integrada en la barra lateral de Home Assistant (**Ingress**) y conectada al complemento oficial de **MariaDB**.

## 1. Configurar el complemento oficial de MariaDB

En Home Assistant → **Ajustes → Complementos → MariaDB → Configuración**, añade la base de datos `colla`, su usuario y sus permisos (conservando lo que ya tengas para `homeassistant`):

```yaml
databases:
  - homeassistant
  - colla
logins:
  - username: colla
    password: TU_CLAVE_SEGURA
rights:
  - username: colla
    database: colla
```

Guarda y reinicia **MariaDB**.

## 2. Instalar este complemento en local

1. Copia la carpeta del proyecto (sin `config.php` ni `config.servidor.php`) en `/addons/colla` de tu Home Assistant (usando Samba, SSH o Studio Code Server).
2. En Home Assistant → **Ajustes → Complementos → Tienda de complementos → ⋮ → Buscar actualizaciones**.
3. En la sección **Complementos locales** verás **Colla Gastronómica**. Pulsa **Instalar**.
4. En la pestaña **Configuración**, introduce en `db_pass` la misma contraseña que pusiste en MariaDB y guarda.
5. Activa **Mostrar en la barra lateral** y pulsa **Iniciar**.

En el primer arranque, si la base de datos `colla` está vacía, el complemento importa automáticamente los datos iniciales (`colla_servidor.sql`) y crea los índices. En arranques posteriores no sobreescribe nada.
