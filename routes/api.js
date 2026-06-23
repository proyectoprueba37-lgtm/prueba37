const express = require('express');
const bcrypt = require('bcryptjs');

module.exports = (pool) => {
  const router = express.Router();

  // LOGIN
  router.post('/login', async (req, res) => {
    try {
      const { email, password } = req.body;
      
      if (!email || !password) {
        return res.status(400).json({ error: 'Email y contraseña requeridos' });
      }

      const connection = await pool.getConnection();
      const [users] = await connection.execute(
        'SELECT * FROM usuarios WHERE email = ?',
        [email]
      );
      connection.release();

      if (users.length === 0) {
        return res.status(401).json({ error: 'Credenciales inválidas' });
      }

      const user = users[0];
      const validPassword = await bcrypt.compare(password, user.password);

      if (!validPassword) {
        return res.status(401).json({ error: 'Credenciales inválidas' });
      }

      req.session.user = { id: user.id, email: user.email, nombre: user.nombre };
      res.json({ message: 'Login exitoso', user: req.session.user });
    } catch (error) {
      console.error(error);
      res.status(500).json({ error: 'Error en login' });
    }
  });

  // LOGOUT
  router.post('/logout', (req, res) => {
    req.session.destroy();
    res.json({ message: 'Logout exitoso' });
  });

  // GET USER PROFILE
  router.get('/profile', (req, res) => {
    if (!req.session.user) {
      return res.status(401).json({ error: 'No autenticado' });
    }
    res.json(req.session.user);
  });

  // GET DASHBOARD DATA
  router.get('/dashboard', async (req, res) => {
    try {
      if (!req.session.user) {
        return res.status(401).json({ error: 'No autenticado' });
      }

      const connection = await pool.getConnection();
      
      // Obtener ingresos
      const [ingresos] = await connection.execute(
        'SELECT * FROM ingresos WHERE usuario_id = ? ORDER BY fecha DESC LIMIT 10',
        [req.session.user.id]
      );

      // Obtener gastos
      const [gastos] = await connection.execute(
        'SELECT * FROM gastos WHERE usuario_id = ? ORDER BY fecha DESC LIMIT 10',
        [req.session.user.id]
      );

      // Obtener deudas
      const [deudas] = await connection.execute(
        'SELECT * FROM deudas WHERE usuario_id = ? ORDER BY fecha_vencimiento ASC',
        [req.session.user.id]
      );

      connection.release();

      res.json({
        ingresos,
        gastos,
        deudas,
        total_ingresos: ingresos.reduce((sum, i) => sum + parseFloat(i.monto), 0),
        total_gastos: gastos.reduce((sum, g) => sum + parseFloat(g.monto), 0)
      });
    } catch (error) {
      console.error(error);
      res.status(500).json({ error: 'Error obteniendo datos' });
    }
  });

  // AGREGAR INGRESO
  router.post('/ingresos', async (req, res) => {
    try {
      if (!req.session.user) {
        return res.status(401).json({ error: 'No autenticado' });
      }

      const { descripcion, monto, fecha, categoria } = req.body;

      const connection = await pool.getConnection();
      await connection.execute(
        'INSERT INTO ingresos (usuario_id, descripcion, monto, fecha, categoria) VALUES (?, ?, ?, ?, ?)',
        [req.session.user.id, descripcion, monto, fecha, categoria || 'Otro']
      );
      connection.release();

      res.json({ message: 'Ingreso agregado exitosamente' });
    } catch (error) {
      console.error(error);
      res.status(500).json({ error: 'Error al agregar ingreso' });
    }
  });

  // AGREGAR GASTO
  router.post('/gastos', async (req, res) => {
    try {
      if (!req.session.user) {
        return res.status(401).json({ error: 'No autenticado' });
      }

      const { descripcion, monto, fecha, categoria } = req.body;

      const connection = await pool.getConnection();
      await connection.execute(
        'INSERT INTO gastos (usuario_id, descripcion, monto, fecha, categoria) VALUES (?, ?, ?, ?, ?)',
        [req.session.user.id, descripcion, monto, fecha, categoria || 'Otro']
      );
      connection.release();

      res.json({ message: 'Gasto agregado exitosamente' });
    } catch (error) {
      console.error(error);
      res.status(500).json({ error: 'Error al agregar gasto' });
    }
  });

  return router;
};
